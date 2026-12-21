<?php

/**
 * This file is part of the Phalcon Crest.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Crest\Command\Make;

use Crest\Command\ProjectCommand;
use Crest\Console\Exceptions\Exception;
use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Contracts\Command\TakesATable;
use Crest\Creation\TemplateEngines;
use Crest\Database\ColumnTypes;
use Crest\Database\Database;
use Crest\Flavor\Flavor;
use Crest\Generator\Controller\ControllerBase;
use Crest\Generator\Controller\ControllerRoute;
use Crest\Generator\FormElements;
use Crest\Generator\Model\ModelNames;
use Crest\Generator\Model\ModuleLocation;
use Crest\Project\ClassName;
use Crest\Project\Config;
use Crest\Stub\Outcome;
use Crest\Stub\Placement;
use Crest\Stub\Stub;
use Phalcon\Db\ColumnInterface;
use Phalcon\Mvc\Model;

use function array_filter;
use function array_values;
use function count;
use function dirname;
use function htmlspecialchars;
use function in_array;
use function method_exists;
use function sprintf;
use function str_replace;
use function ucfirst;

/**
 * Generates the CRUD pages of one table for an MVC project (#56): a model, a
 * form, a controller and three views.
 *
 * crest owns the base of the model, the base of the form and the base of the
 * controller, and writes them again when they change. The developer owns the
 * model, the form, the controller and the views, and crest writes them one
 * time. --force replaces the form, the controller and the views. It does not
 * replace the model: make:model --force does that. So a second run after a new
 * column updates the two bases, and the pages show the column.
 *
 * Each check comes before the first write (spec 3.4), so a run that stops
 * leaves the project as it was. The checks that read only files come before
 * crest boots the project, and crest boots it one time.
 *
 * With --module, the files go into the module, in its namespace
 * (ModuleLocation). The module must exist: make:module writes it.
 *
 * With models.schema (#69), the pages read the table of that schema. With a
 * list of schemas (#86), the name gives the schema: <schema>.<table>, or a
 * table of the default schema. Only the model needs the schema: its base
 * calls setSchema(), and the controller and the form use the model.
 */
final class ScaffoldCommand extends ProjectCommand implements TakesATable
{
    private const BASE_FOLDER = 'Base';

    private const KEPT = 'Kept %s: it exists; pass --force to replace it';

    /**
     * The id of the URL as the controller reads it. An integer key is a cast.
     * The views encode a text key: phtml with rawurlencode(), Volt with its
     * url_encode filter, which is urlencode() (#85). So the controller decodes
     * it with the function that goes with the engine.
     */
    private static function keyValue(string $type, string $engine): string
    {
        if ('int' === $type) {
            return '(int) $id';
        }

        return TemplateEngines::VOLT === $engine ? 'urldecode($id)' : 'rawurldecode($id)';
    }

    /**
     * The folder and the namespace of a kind of class: a path of the project,
     * or a folder of the module. A path that no psr-4 entry covers stops the
     * command.
     *
     * @return array{string, string}
     */
    private static function place(Config $config, ?ModuleLocation $module, string $key, string $part): array
    {
        if (null === $module) {
            return [$config->path($key), $config->namespaceFor($key)];
        }

        return [$module->folder($part), $module->namespaceOf($part)];
    }

    public function define(): Definition
    {
        return Definition::for('make:scaffold', 'Create MVC CRUD pages for a database table')
            ->argument('table', true, 'Table name, e.g. users')
            // No declared default: resolveOptions() supplies false for a flag.
            ->option('force', 'Overwrite the controller, the form and the views')
            ->option('module=s', 'Write the pages into a module, e.g. admin')
            ->help(
                'Writes CRUD pages for one table of the database: a model, a form, a controller and three views. The '
                . 'pages have no login and no CSRF check.'
                . "\n\n"
                . 'Run it again when the table changes: crest writes the bases of the model and the form again.'
            )
            ->example('make:scaffold users')
            ->example('make:scaffold users --module=admin');
    }

    public function handle(Input $input, Output $output): int
    {
        $table  = $input->argumentString('table');
        $force  = true === $input->option('force');
        $config = $this->config($input);

        // The pages are views (#83).
        if (false === $config->hasViews()) {
            throw new Exception(
                "make:scaffold writes views, and this project has no views ('views' => false in crest.php)"
            );
        }

        // The views of the engine of the project (#85).
        $engine = $config->templateEngine();

        if (false === in_array($engine, [Config::PHTML, TemplateEngines::VOLT], true)) {
            throw new Exception(
                sprintf("unknown templateEngine '%s' in crest.php; expected phtml or volt", $engine)
            );
        }

        $value  = $input->optionStringOrNull('module');
        $module = null === $value ? null : ModuleLocation::existing($config, $value);
        $names  = ModelNames::of($config->models());

        // A schema that models.schema does not have stops before the boot,
        // and <default>.<table> is the table (#86).
        $table = $names->schemaNames->nameOf($table);

        $class = $names->tableClasses->classOf($table);

        $route  = ControllerRoute::of($table, $class . ControllerRoute::SUFFIX);

        [$formFolder, $formNamespace]             = self::place($config, $module, 'form', ModuleLocation::FORMS);
        [$controllerFolder, $controllerNamespace] = self::place(
            $config,
            $module,
            'controller',
            ModuleLocation::CONTROLLERS
        );

        // The result is not necessary: this stops the command before the boot when
        // no psr-4 entry covers the path of the models.
        self::place($config, $module, 'model', ModuleLocation::MODELS);

        $adapter = Database::adapter($config);

        $names->schemaNames->checkSchema($adapter);

        ColumnTypes::ofName($adapter, $names->schemaNames, $table);

        $columns = $adapter->describeColumns(
            $names->schemaNames->tableOf($table),
            $names->schemaNames->schemaOf($table)
        );

        $key    = $this->primaryKey($columns, $table);
        $models = new ModelCommand();
        $plan   = $models->readTable($adapter, $config, $module, $names, $table);

        $this->checkAccessors($plan->names, $table);

        $elements = FormElements::of($columns, $plan->names);

        if (0 === $elements->editCount) {
            throw new Exception(sprintf("table '%s' has no columns for a form", $table));
        }

        $models->writeTable($config, $plan, false, $output, 'make:model --force replaces it');

        $writer = $this->writer($config);
        $base   = $class . 'FormBase';
        $file   = $formFolder . '/' . self::BASE_FOLDER . '/' . $base . '.php';

        $this->reportOwned(
            $output,
            $writer->renderOwned(
                $file,
                'scaffold-form-base',
                [
                    'class'     => $base,
                    'command'   => 'make:scaffold ' . $table . (null === $module ? '' : ' --module=' . $module->key),
                    'elements'  => $elements->code,
                    'imports'   => $elements->imports,
                    'namespace' => $formNamespace . '\\' . self::BASE_FOLDER,
                ]
            ),
            $file
        );

        foreach ($elements->skipped as $column) {
            $output->line(sprintf('Skipped %s: a binary column has no field in the form', $column));
        }

        $this->report(
            $output,
            $writer->renderOnce(
                $formFolder . '/' . $class . 'Form.php',
                'scaffold-form',
                [
                    'base'          => $base,
                    'baseNamespace' => $formNamespace . '\\' . self::BASE_FOLDER,
                    'class'         => $class . 'Form',
                    'namespace'     => $formNamespace,
                ],
                $force
            ),
            $formFolder . '/' . $class . 'Form.php'
        );

        $placement = Placement::in($controllerFolder, $controllerNamespace, $class . ControllerRoute::SUFFIX);
        $url       = (null === $module ? '' : $module->key . '/') . $route;
        $values    = [
            'base'           => ControllerBase::NAME,
            'baseNamespace'  => ControllerBase::namespace($placement->namespace),
            'class'          => $placement->class,
            'form'           => $class . 'Form',
            'formNamespace'  => $formNamespace,
            'key'            => $plan->names[$key->getName()],
            'keyLabel'       => htmlspecialchars(ucfirst(str_replace('_', ' ', $key->getName()))),
            'keyValue'       => self::keyValue(ColumnTypes::type($key->getType()), $engine),
            'model'          => $plan->class,
            'modelNamespace' => $plan->namespace,
            'namespace'      => $placement->namespace,
            'route'          => $route,
            'table'          => $table,
            'url'            => $url,
        ];
        $controllerBase = ControllerBase::file(dirname($placement->file));

        // The base first: a controller never exists without its base.
        $this->reportOwned(
            $output,
            $writer->renderOwned(
                $controllerBase,
                'controller-base',
                ['class' => ControllerBase::NAME, 'namespace' => $values['baseNamespace']]
            ),
            $controllerBase
        );
        $this->report(
            $output,
            $writer->renderOnce($placement->file, 'scaffold-controller', $values, $force),
            $placement->file
        );

        $views = null === $module ? $config->path('views') : $module->folder(ModuleLocation::VIEWS);

        // A Volt view is a .volt file from scaffold-volt-view-<view> (#85).
        $volt = TemplateEngines::VOLT === $engine ? TemplateEngines::VOLT . '-' : '';

        foreach (['index', 'new', 'edit'] as $view) {
            $file = $views . '/' . $route . '/' . $view . '.' . $engine;

            $this->report(
                $output,
                $writer->renderOnce($file, 'scaffold-' . $volt . 'view-' . $view, $values, $force),
                $file
            );
        }

        $output->write(
            $this->stub($config)->render(
                Stub::FRAGMENT_PREFIX . 'guidance-scaffold' . (null === $module ? '' : '-module'),
                [
                    'module'    => null === $module ? '' : $module->key,
                    'namespace' => $placement->namespace,
                    'table'     => $table,
                    'url'       => $url,
                ]
            )
        );

        return 0;
    }

    protected function flavors(): array
    {
        return [Flavor::MVC];
    }

    /**
     * Form::bind() calls set<Name>() on the entity when it exists, and
     * Form::getValue() calls get<Name>(). So a column `source` calls
     * Model::setSource(), and each save fails. PHP finds a method without
     * regard to case, as Form::toCamelize() needs.
     *
     * @param array<string, string> $names The column and its property
     */
    private function checkAccessors(array $names, string $table): void
    {
        foreach ($names as $column => $property) {
            $name = ClassName::studly($property);

            if (
                true === method_exists(Model::class, 'get' . $name)
                || true === method_exists(Model::class, 'set' . $name)
            ) {
                throw new Exception(
                    sprintf(
                        "column '%s' gives the property '%s', and Phalcon\\Mvc\\Model has a method with that name; "
                        . 'give it another name with make:model %s --property=%s=<name>',
                        $column,
                        $property,
                        $table,
                        $column
                    )
                );
            }
        }
    }

    /**
     * The column of the primary key: the pages find a row by one column.
     *
     * @param array<ColumnInterface> $columns
     */
    private function primaryKey(array $columns, string $table): ColumnInterface
    {
        $keys = array_values(
            array_filter($columns, static fn (ColumnInterface $column): bool => $column->isPrimary())
        );

        if ([] === $keys) {
            throw new Exception(sprintf("table '%s' has no primary key; make:scaffold needs one", $table));
        }

        if (1 < count($keys)) {
            throw new Exception(
                sprintf("table '%s' has a composite primary key; make:scaffold needs one column", $table)
            );
        }

        return $keys[0];
    }

    /**
     * The line for a file that the developer owns.
     */
    private function report(Output $output, Outcome $outcome, string $file): void
    {
        if (Outcome::Kept === $outcome) {
            $output->line(sprintf(self::KEPT, $file));

            return;
        }

        $output->success(sprintf('Created %s', $file));
    }
}
