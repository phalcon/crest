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
use Crest\Project\Layout;
use Crest\Stub\Stub;

/**
 * The CLI project of `new` (#12): cli.php runs the tasks through the front,
 * and MainTask is the task that runs with no name. DispatcherProvider sets
 * the default namespace of the tasks. With a database, DbProvider sets the
 * db service that make:model reads, as in MVC.
 *
 * The project has no web file and no web value. It uses the shared main
 * stubs with the CLI parts (#187), so its stubs have no web placeholder.
 */
final class CliSkeleton implements Skeleton
{
    /**
     * The task that runs with no task name: `php cli.php` runs `main`.
     */
    private const SEED = 'MainTask';

    public function engines(): TemplateEngines
    {
        return new TemplateEngines($this->flavor(), []);
    }

    public function entry(): string
    {
        return $this->path('task') . '/' . self::SEED . '.php';
    }

    public function files(Answers $answers): array
    {
        $provider = $this->path('provider');
        $files    = [
            Stub::PROJECT_PREFIX . 'cli'                 => Layout::CLI_SCRIPT,
            Stub::PROJECT_PREFIX . 'provider-dispatcher' => $provider . '/DispatcherProvider.php',
        ];

        $database = (new DatabaseFiles($answers->database))->provider();

        if (null !== $database) {
            $files[$database] = $provider . '/DbProvider.php';
        }

        return $files;
    }

    public function flavor(): Flavor
    {
        return Flavor::CLI;
    }

    /**
     * MainTask comes from the stub of make:task.
     */
    public function seed(Stub $stub, Answers $answers): array
    {
        return [
            $this->entry() => $stub->render(
                'task',
                ['class' => self::SEED, 'namespace' => $this->taskNamespace($answers), 'task' => 'main']
            ),
        ];
    }

    /**
     * The dispatcher stub is the same for MVC and CLI (#187). Phalcon\Cli
     * sorts before Phalcon\Di, so its use line is the first one.
     */
    public function values(Answers $answers): array
    {
        return [
            'cliScript'          => Layout::CLI_SCRIPT,
            'dbProvider'         => $this->dbProvider($answers->database),
            'dbUse'              => DatabaseChoice::NONE === $answers->database
                ? ''
                : 'use ' . $this->providerNamespace($answers) . "\\DbProvider;\n",
            'dispatcherUseFirst' => "use Phalcon\\Cli\\Dispatcher;\n",
            'dispatcherUseLast'  => '',
            'handlerNamespace'   => $this->taskNamespace($answers),
            'handlers'           => 'tasks',
            'providerNamespace'  => $this->providerNamespace($answers),
            'providerPath'       => $this->path('provider'),
            'seed'               => self::SEED,
            'taskPath'           => $this->path('task'),
        ];
    }

    /**
     * The line of DbProvider in providers() of the front, before
     * DispatcherProvider, as in MVC. The SQLite provider gets the project
     * root, because DB_NAME is relative to it.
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
        return Config::defaultPaths(Flavor::CLI)[$key];
    }

    private function providerNamespace(Answers $answers): string
    {
        return $answers->namespace . '\\Providers';
    }

    private function taskNamespace(Answers $answers): string
    {
        return $answers->namespace . '\\Tasks';
    }
}
