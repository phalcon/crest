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

use Crest\Console\Output;
use Crest\Creation\Exceptions\DbServiceExists;
use Crest\Creation\Exceptions\NoDatabaseToAdd;
use Crest\Project\Bootstrap;
use Crest\Project\Config;
use Crest\Stub\ArtifactWriter;
use Crest\Stub\Exceptions\FileExists;
use Crest\Stub\Stub;
use Phalcon\Contracts\Container\Service\Collection;
use Phalcon\Di\DiInterface;
use Throwable;

use function basename;
use function file_exists;
use function is_file;
use function sprintf;

/**
 * Adds a database to a project that exists (#82): make:database, and
 * `crest init --database` after it writes crest.php (#95). The project gets
 * what `crest new --database` gives a new project, from the same stubs.
 *
 * Crest changes no file that exists. It writes DbProvider and the SQLite
 * files, and prints the lines to add to each file that exists: the front
 * controller, the compose file, the Dockerfile, .gitignore and .env.
 */
final class DatabaseSetup
{
    /**
     * The class of the provider in the provider path, as `crest new` writes
     * it.
     */
    public const PROVIDER = 'DbProvider';

    /**
     * The service of the database in the container of the project.
     */
    private const SERVICE = 'db';

    public function __construct(private readonly Config $config, private readonly Stub $stub)
    {
    }

    /**
     * Stops when the provider folder has DbProvider, unless --force. init
     * calls it before it writes crest.php: thus a run that stops changes
     * nothing.
     */
    public static function guard(string $folder, bool $force): void
    {
        $file = self::file($folder);

        if (true === is_file($file) && false === $force) {
            throw new FileExists($file);
        }
    }

    private static function file(string $folder): string
    {
        return $folder . '/' . self::PROVIDER . '.php';
    }

    /**
     * Writes DbProvider and the SQLite files, then prints the lines to add
     * (DatabaseGuidance).
     * A SQLite file that exists stays, also with --force: git ignores it, so
     * nothing can restore its data.
     */
    public function add(DatabaseChoice $database, Output $output, bool $force): void
    {
        $files  = new DatabaseFiles($database);
        $name   = $files->provider()
            ?? throw new NoDatabaseToAdd();
        $folder = $this->config->path('provider');

        $database->checkService($this->config->runtime());
        self::guard($folder, $force);

        $root      = $this->config->root();
        $namespace = $this->config->namespaceFor('provider');
        // DB_NAME and DB_USERNAME come from the folder name, as `new` uses
        // the name of the project.
        $values = [
            ...$files->values($this->stub, basename($root)),
            'providerNamespace' => $namespace,
        ];

        ArtifactWriter::write(self::file($folder), $this->stub->render($name, $values));
        $output->success(sprintf('Created %s', self::file($folder)));

        foreach ($files->files() as $path => $contents) {
            $file = $root . '/' . $path;

            if (true === file_exists($file)) {
                $output->line(sprintf('Kept %s: it exists', $file));

                continue;
            }

            ArtifactWriter::write($file, $contents);
            $output->success(sprintf('Created %s', $file));
        }

        (new DatabaseGuidance($this->config, $this->stub))->print($output, $database, $values);
    }

    /**
     * Stops when the container of the project has a db service, and the
     * provider folder has no DbProvider (#97). With a DbProvider, the file
     * check of add() decides: DbProvider gives the db service itself. Only
     * make:database calls it: init runs before the project has its
     * autoloader. A front that does not boot, for example with no vendor/, or
     * no front, does not stop the command.
     */
    public function checkContainer(): void
    {
        if (true === is_file(self::file($this->config->path('provider')))) {
            return;
        }

        try {
            $container = Bootstrap::container($this->config);
        } catch (Throwable) {
            return;
        }

        if (
            ($container instanceof DiInterface || $container instanceof Collection)
            && true === $container->has(self::SERVICE)
        ) {
            throw new DbServiceExists();
        }
    }
}
