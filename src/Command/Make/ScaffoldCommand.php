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
use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Contracts\Command\TakesATable;
use Crest\Database\ColumnTypes;
use Crest\Database\Database;
use Crest\Flavor\Flavor;
use Crest\Generator\Model\ArtifactFolder;
use Crest\Generator\Model\ModelNames;
use Crest\Generator\Model\ModelReader;
use Crest\Generator\Model\ModuleLocation;
use Crest\Generator\Scaffold\FormElements;
use Crest\Generator\Scaffold\ScaffoldChecks;
use Crest\Generator\Scaffold\ScaffoldPlan;
use Crest\Stub\Outcome;

use function sprintf;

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
    private const KEPT = 'Kept %s: it exists; pass --force to replace it';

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

        ScaffoldChecks::views($config);

        $engine = ScaffoldChecks::engine($config);
        $value  = $input->optionStringOrNull('module');
        $module = null === $value ? null : ModuleLocation::existing($config, $value);
        $names  = ModelNames::of($config->models());

        // A schema that models.schema does not have stops before the boot,
        // and <default>.<table> is the table (#86).
        $table = $names->schemaNames->nameOf($table);
        $plan  = ScaffoldPlan::of(
            new ArtifactFolder($config, $module),
            $table,
            $names->tableClasses->classOf($table),
            $engine
        );

        $adapter = Database::adapter($config);

        $names->schemaNames->checkSchema($adapter);

        ColumnTypes::ofName($adapter, $names->schemaNames, $table);

        $columns = $adapter->describeColumns(
            $names->schemaNames->tableOf($table),
            $names->schemaNames->schemaOf($table)
        );

        $key   = ScaffoldChecks::primaryKey($columns, $table);
        $model = (new ModelReader($this->stub($config)))->readTable($adapter, $config, $module, $names, $table);

        ScaffoldChecks::accessors($model->names, $table);

        $elements = FormElements::of($columns, $model->names);

        ScaffoldChecks::formColumns($elements, $table);

        $this->writeTable($config, $model, false, $output, 'make:model --force replaces it');

        $writer = $this->writer($config);

        $this->reportOwned(
            $output,
            $writer->renderOwned($plan->formBase, 'scaffold-form-base', $plan->formBaseValues($elements)),
            $plan->formBase
        );

        foreach ($elements->skipped as $column) {
            $output->line(sprintf('Skipped %s: a binary column has no field in the form', $column));
        }

        $this->report(
            $output,
            $writer->renderOnce($plan->form, 'scaffold-form', $plan->formValues, $force),
            $plan->form
        );

        // The base first: a controller never exists without its base.
        $this->reportOwned(
            $output,
            $writer->renderOwned($plan->controllerBase, 'controller-base', $plan->controllerBaseValues),
            $plan->controllerBase
        );

        $values = $plan->values($key, $model->names[$key->getName()], $model->class, $model->namespace);

        $this->report(
            $output,
            $writer->renderOnce($plan->controller->file, 'scaffold-controller', $values, $force),
            $plan->controller->file
        );

        foreach ($plan->views as $file => $stub) {
            $this->report($output, $writer->renderOnce($file, $stub, $values, $force), $file);
        }

        $output->write($this->stub($config)->render($plan->guidance, $plan->guidanceValues));

        return 0;
    }

    protected function flavors(): array
    {
        return [Flavor::MVC];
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
