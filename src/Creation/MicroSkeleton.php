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
use Crest\Project\Config;
use Crest\Stub\Stub;

/**
 * The Micro project of `new` (#17): the front mounts each handler of
 * routes(), and IndexHandler answers GET / with JSON. UrlProvider sets the
 * base URI of the url service, as in MVC. With a database, DbProvider sets
 * the db service that make:model reads, as in MVC.
 *
 * The project has the web files and the web values, as MVC and ADR.
 */
final class MicroSkeleton implements Skeleton
{
    /**
     * The handler that answers GET /.
     */
    private const SEED = 'IndexHandler';

    public function engines(): TemplateEngines
    {
        return new TemplateEngines($this->flavor(), [TemplateEngines::NONE]);
    }

    public function entry(): string
    {
        return $this->path('handler') . '/' . self::SEED . '.php';
    }

    public function files(Answers $answers): array
    {
        $provider = $this->path('provider');
        $files    = [
            ...ProjectFiles::WEB,
            Stub::PROJECT_PREFIX . 'provider-url' => $provider . '/UrlProvider.php',
        ];

        $database = (new DatabaseFiles($answers->database))->provider();

        if (null !== $database) {
            $files[$database] = $provider . '/DbProvider.php';
        }

        return $files;
    }

    public function flavor(): Flavor
    {
        return Flavor::MICRO;
    }

    /**
     * IndexHandler comes from the stub of the handlers.
     */
    public function seed(Stub $stub, Answers $answers): array
    {
        return [
            $this->entry() => $stub->render(
                'handler',
                ['class' => self::SEED, 'namespace' => $this->handlerNamespace($answers)]
            ),
        ];
    }

    public function values(Answers $answers): array
    {
        $database = new DatabaseFiles($answers->database);

        return [
            ...ProjectFiles::webValues(),
            'dbProvider'        => $database->providerLine(),
            'dbUse'             => $database->useLine($this->providerNamespace($answers)),
            'handlerNamespace'  => $this->handlerNamespace($answers),
            'handlerPath'       => $this->path('handler'),
            'providerNamespace' => $this->providerNamespace($answers),
            'providerPath'      => $this->path('provider'),
            'seed'              => self::SEED,
        ];
    }

    private function handlerNamespace(Answers $answers): string
    {
        return $answers->namespace . '\\Handlers';
    }

    /**
     * A default path of the flavor, relative to the project root.
     */
    private function path(string $key): string
    {
        return Config::defaultPaths(Flavor::MICRO)[$key];
    }

    private function providerNamespace(Answers $answers): string
    {
        return $answers->namespace . '\\Providers';
    }
}
