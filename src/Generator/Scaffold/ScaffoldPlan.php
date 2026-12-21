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

namespace Crest\Generator\Scaffold;

use Crest\Database\ColumnTypes;
use Crest\Generator\Controller\ControllerBase;
use Crest\Generator\Controller\ControllerRoute;
use Crest\Generator\Model\ArtifactFolder;
use Crest\Generator\Model\ModuleLocation;
use Crest\Project\Config;
use Crest\Stub\Placement;
use Crest\Stub\Stub;
use Phalcon\Db\ColumnInterface;

use function dirname;
use function htmlspecialchars;
use function ksort;
use function str_replace;
use function ucfirst;

/**
 * The files of make:scaffold and the values of their stubs (#56). crest makes
 * the plan before it boots the project, so a name or a folder that stops the
 * command stops it before the boot. The values that need the table come
 * after the boot: formBaseValues() and values().
 */
final readonly class ScaffoldPlan
{
    private const BASE_FOLDER = 'Base';

    /**
     * $views has the file of each view and its stub. $controllerValues has
     * the values of the controller and the views that are known before the
     * read of the table.
     *
     * @param array<string, string> $controllerBaseValues
     * @param array<string, string> $formValues
     * @param array<string, string> $guidanceValues
     * @param array<string, string> $views
     * @param array<string, string> $controllerValues
     */
    private function __construct(
        public Placement $controller,
        public string $controllerBase,
        public array $controllerBaseValues,
        public string $form,
        public string $formBase,
        public array $formValues,
        public string $guidance,
        public array $guidanceValues,
        public array $views,
        private string $command,
        private array $controllerValues,
        private string $engine,
    ) {
    }

    /**
     * The route first, then the folders of the form, the controller and the
     * model, then the folder of the views. A name that the dispatcher cannot
     * find, or a path that no psr-4 entry covers, stops the command.
     *
     * @param string $engine phtml or volt (ScaffoldChecks::engine())
     */
    public static function of(ArtifactFolder $folder, string $table, string $class, string $engine): self
    {
        $route = ControllerRoute::of($table, $class . ControllerRoute::SUFFIX);

        [$formFolder, $formNamespace]             = $folder->of('form', ModuleLocation::FORMS);
        [$controllerFolder, $controllerNamespace] = $folder->of('controller', ModuleLocation::CONTROLLERS);

        // The result is not necessary: this stops the command before the
        // boot when no psr-4 entry covers the path of the models.
        $folder->of('model', ModuleLocation::MODELS);

        $module        = $folder->module?->key;
        $controller    = Placement::in($controllerFolder, $controllerNamespace, $class . ControllerRoute::SUFFIX);
        $baseNamespace = ControllerBase::namespace($controller->namespace);
        $url           = (null === $module ? '' : $module . '/') . $route;
        $folderOf      = $folder->path('views', ModuleLocation::VIEWS) . '/' . $route . '/';

        // A Volt view is a .volt file from scaffold-volt-view-<view> (#85).
        $volt  = Config::VOLT === $engine ? Config::VOLT . '-' : '';
        $views = [];

        foreach (['index', 'new', 'edit'] as $view) {
            $views[$folderOf . $view . '.' . $engine] = 'scaffold-' . $volt . 'view-' . $view;
        }

        return new self(
            controller: $controller,
            controllerBase: ControllerBase::file(dirname($controller->file)),
            controllerBaseValues: [
                'class'     => ControllerBase::NAME,
                'namespace' => $baseNamespace,
            ],
            form: $formFolder . '/' . $class . 'Form.php',
            formBase: $formFolder . '/' . self::BASE_FOLDER . '/' . $class . 'FormBase.php',
            formValues: [
                'base'          => $class . 'FormBase',
                'baseNamespace' => $formNamespace . '\\' . self::BASE_FOLDER,
                'class'         => $class . 'Form',
                'namespace'     => $formNamespace,
            ],
            guidance: Stub::FRAGMENT_PREFIX . 'guidance-scaffold' . (null === $module ? '' : '-module'),
            guidanceValues: [
                'module'    => $module ?? '',
                'namespace' => $controller->namespace,
                'table'     => $table,
                'url'       => $url,
            ],
            views: $views,
            command: 'make:scaffold ' . $table . (null === $module ? '' : ' --module=' . $module),
            controllerValues: [
                'base'          => ControllerBase::NAME,
                'baseNamespace' => $baseNamespace,
                'class'         => $controller->class,
                'form'          => $class . 'Form',
                'formNamespace' => $formNamespace,
                'namespace'     => $controller->namespace,
                'route'         => $route,
                'table'         => $table,
                'url'           => $url,
            ],
            engine: $engine,
        );
    }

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

        return Config::VOLT === $engine ? 'urldecode($id)' : 'rawurldecode($id)';
    }

    /**
     * The values of the base of the form: its fields come from the table.
     *
     * @return array<string, string>
     */
    public function formBaseValues(FormElements $elements): array
    {
        return [
            'class'     => $this->formValues['base'],
            'command'   => $this->command,
            'elements'  => $elements->code,
            'imports'   => $elements->imports,
            'namespace' => $this->formValues['baseNamespace'],
        ];
    }

    /**
     * The values of the controller and the views: the key comes from the
     * table, and the model from the read phase of make:model.
     *
     * @param string $property       The property of the key column
     * @param string $model          The class of the model
     * @param string $modelNamespace The namespace of the model
     *
     * @return array<string, string>
     */
    public function values(ColumnInterface $key, string $property, string $model, string $modelNamespace): array
    {
        $values = $this->controllerValues + [
            'key'            => $property,
            'keyLabel'       => htmlspecialchars(ucfirst(str_replace('_', ' ', $key->getName()))),
            'keyValue'       => self::keyValue(ColumnTypes::type($key->getType()), $this->engine),
            'model'          => $model,
            'modelNamespace' => $modelNamespace,
        ];
        ksort($values);

        return $values;
    }
}
