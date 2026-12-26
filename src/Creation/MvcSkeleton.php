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

namespace Crest\Creation;

use Crest\Contracts\Creation\Skeleton;
use Crest\Flavor\Flavor;
use Crest\Generator\Controller\ControllerBase;
use Crest\Project\Config;
use Crest\Stub\Stub;

/**
 * The MVC project of `new`: IndexController and its view answer GET /. The
 * controllers extend the base that crest owns (ControllerBase, #46). Three
 * providers set the dispatcher, the url service and the view. With a database,
 * DbProvider sets the db service that make:model reads (#54).
 *
 * A stub that depends on the view engine has the engine name after the
 * prefix: project-<engine>-<part>. A view file has the engine name as its
 * extension. ViewFiles gives the view provider, its lines in the front and
 * the Volt cache (#17).
 *
 * With the engine none (#83), the project has no views: no view provider, no
 * layout and no view. The front turns the implicit view off, and
 * IndexController returns JSON (project-none-controller).
 */
final class MvcSkeleton implements Skeleton
{
    /**
     * The controller that answers GET / with the default routes of the
     * router. GeneratedMvcProjectTest sends GET / through the generated
     * application to make sure of it.
     */
    private const SEED = 'IndexController';

    public function engines(): TemplateEngines
    {
        return new TemplateEngines($this->flavor(), ['phtml', TemplateEngines::VOLT, TemplateEngines::NONE]);
    }

    public function entry(): string
    {
        return $this->path('controller') . '/' . self::SEED . '.php';
    }

    public function files(Answers $answers): array
    {
        $viewFiles = $this->views($answers);
        $view      = $viewFiles->provider();
        $provider  = $this->path('provider');
        $files     = [
            ...ProjectFiles::WEB,
            Stub::PROJECT_PREFIX . 'provider-dispatcher' => $provider . '/DispatcherProvider.php',
            Stub::PROJECT_PREFIX . 'provider-url'        => $provider . '/UrlProvider.php',
        ];

        if (null !== $view) {
            $name   = $viewFiles->engine();
            $prefix = Stub::PROJECT_PREFIX . $name . '-';
            $views  = $this->path('views');
            $files += [
                $view              => $provider . '/ViewProvider.php',
                $prefix . 'layout' => $views . '/index.' . $name,
                $prefix . 'index'  => $views . '/index/index.' . $name,
            ];
        }

        $database = (new DatabaseFiles($answers->database))->provider();

        if (null !== $database) {
            $files[$database] = $provider . '/DbProvider.php';
        }

        return $files;
    }

    public function flavor(): Flavor
    {
        return Flavor::MVC;
    }

    /**
     * The base and the controller come from the stubs of make:controller.
     * The base is the same file as make:controller writes. Thus a later
     * make:controller finds it the same, or updates it.
     *
     * With Volt, the cache folder gets a .gitignore that keeps the compiled
     * views out of git, and keeps the folder itself.
     */
    public function seed(Stub $stub, Answers $answers): array
    {
        $namespace = $this->controllerNamespace($answers);
        $base      = ControllerBase::namespace($namespace);
        $views     = $this->views($answers);

        return $views->files() + [
            ControllerBase::file($this->path('controller')) => $stub->render(
                'controller-base',
                ['class' => ControllerBase::NAME, 'namespace' => $base]
            ),
            $this->entry() => $stub->render(
                false === $views->hasViews()
                    ? Stub::PROJECT_PREFIX . TemplateEngines::NONE . '-controller'
                    : 'controller',
                [
                    'base'          => ControllerBase::NAME,
                    'baseNamespace' => $base,
                    'class'         => self::SEED,
                    'namespace'     => $namespace,
                ]
            ),
        ];
    }

    /**
     * The values of the views are whole lines, as dbUse and dbProvider. A
     * project with no views gets empty lines, and the front turns the
     * implicit view off: Phalcon\Mvc\Application otherwise needs a view
     * service. viewsPath stays for a published front from before #83.
     *
     * The dispatcher stub is the same for MVC and CLI (#187). Phalcon\Mvc
     * sorts after Phalcon\Di, so its use line is the last one.
     * controllerNamespace stays for a copy of the dispatcher from 2.0.
     */
    public function values(Answers $answers): array
    {
        $none  = DatabaseChoice::NONE === $answers->database;
        $views = $this->views($answers);

        return [
            ...ProjectFiles::webValues(),
            'baseFolder'          => ControllerBase::FOLDER,
            'controllerNamespace' => $this->controllerNamespace($answers),
            'controllerPath'      => $this->path('controller'),
            'dbProvider'          => $this->dbProvider($answers->database),
            'dbUse'               => true === $none
                ? ''
                : 'use ' . $this->providerNamespace($answers) . "\\DbProvider;\n",
            'dispatcherUseFirst'  => '',
            'dispatcherUseLast'   => "use Phalcon\\Mvc\\Dispatcher;\n",
            'handlerNamespace'    => $this->controllerNamespace($answers),
            'handlers'            => 'controllers',
            'implicitView'        => true === $views->hasViews() ? '' : '->useImplicitView(false)',
            'providerNamespace'   => $this->providerNamespace($answers),
            'providerPath'        => $this->path('provider'),
            'seed'                => self::SEED,
            'viewProvider'        => $views->providerLine($this->path('views')),
            'viewUse'             => $views->useLine($this->providerNamespace($answers)),
            'viewsPath'           => $this->path('views'),
            'viewsRow'            => true === $views->hasViews()
                ? '| `' . $this->path('views') . '/` | The views. `GET /` shows the view `index/index` in the layout '
                    . "`index` |\n"
                : '',
            'voltCache'           => ViewFiles::VOLT_CACHE,
        ];
    }

    private function controllerNamespace(Answers $answers): string
    {
        return $answers->namespace . '\\Controllers';
    }

    /**
     * The line of DbProvider in providers() of the front, before
     * DispatcherProvider. The SQLite provider gets the project root, because
     * DB_NAME is relative to it.
     */
    private function dbProvider(DatabaseChoice $database): string
    {
        if (DatabaseChoice::NONE === $database) {
            return '';
        }

        return '            new DbProvider(' . (new DatabaseFiles($database))->arguments() . "),\n";
    }

    /**
     * A default path of the flavor, relative to the project root.
     */
    private function path(string $key): string
    {
        return Config::defaultPaths(Flavor::MVC)[$key];
    }

    private function providerNamespace(Answers $answers): string
    {
        return $answers->namespace . '\\Providers';
    }

    /**
     * The view files of the engine of the answers, or of the default engine.
     */
    private function views(Answers $answers): ViewFiles
    {
        return ViewFiles::of($this->engines(), $answers);
    }
}
