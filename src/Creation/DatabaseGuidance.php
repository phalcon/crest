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
use Crest\Contracts\Flavor\HasModels;
use Crest\Contracts\Flavor\RegistersProviders;
use Crest\Flavor\Flavor;
use Crest\Flavor\Flavors;
use Crest\Project\Bootstrap;
use Crest\Project\Config;
use Crest\Stub\Stub;

use function basename;
use function explode;
use function in_array;
use function sprintf;
use function trim;

/**
 * The lines that make:database and `crest init --database` print after they
 * write DbProvider (#82): what to add to each file that exists. Crest changes
 * no file that exists.
 */
final class DatabaseGuidance
{
    public function __construct(private readonly Config $config, private readonly Stub $stub)
    {
    }

    /**
     * The last line of the database lines of `new` and make:database.
     * make:model is MVC only, make:repository ADR only (#84).
     */
    public static function next(Flavor $flavor): string
    {
        return Flavors::of($flavor) instanceof HasModels
            ? 'Then crest make:model <table> reads it.'
            : 'Then crest make:repository <table> reads it.';
    }

    /**
     * Prints the lines to add to each file that exists: the front controller,
     * the compose file, the Dockerfile, .gitignore and .env. Then the next
     * step.
     *
     * @param array<string, string> $values The values of the project stubs,
     *                                      with providerNamespace
     */
    public function print(Output $output, DatabaseChoice $database, array $values): void
    {
        $compose = ComposeFile::of($this->config->root());

        $this->guidance($database, $output, $values['providerNamespace']);
        $this->server($database, $output, $values, $compose);
        $this->lines($output, 'Add to .gitignore', $values['databaseIgnore']);

        // Without a compose file, nothing gives .env to the app, and DB_HOST
        // would name a service that does not exist.
        if (null !== $compose || false === $database->hasService()) {
            $this->lines($output, 'Add to .env', $values['databaseEnv']);
        }

        $output->line();
        $output->line(self::next($this->config->flavor()));
    }

    /**
     * The registration of DbProvider in the front controller, from the stub
     * fragment-guidance-database. An ADR front that declares
     * registerProviders() gets only the line to add (#81). With no front
     * controller, the line for the container of the project, and no line for
     * a front (#97).
     */
    private function guidance(DatabaseChoice $database, Output $output, string $namespace): void
    {
        $flavor    = $this->config->flavor();
        $bootstrap = $this->config->bootstrap();
        $name      = Stub::FRAGMENT_PREFIX . 'guidance-database';
        $values    = [
            'class'     => DatabaseSetup::PROVIDER,
            'namespace' => $namespace,
        ];

        if (null === $bootstrap) {
            $output->write(
                $this->stub->render(
                    $name . '-no-front',
                    $values + ['arguments' => (new DatabaseFiles($database))->arguments('$projectRoot')]
                )
            );

            return;
        }

        $front   = Flavors::of($flavor) instanceof RegistersProviders ? Bootstrap::overriding($bootstrap) : null;
        $values += ['arguments' => (new DatabaseFiles($database))->arguments()];

        $output->write(
            null === $front
                ? $this->stub->render($name, $values)
                : $this->stub->render($name . '-override', $values + ['front' => $front])
        );
    }

    /**
     * The lines to add to a file that exists, each with an indent, after
     * their heading. Nothing when the database has no lines for the file.
     */
    private function lines(Output $output, string $heading, string $lines): void
    {
        $lines = trim($lines, "\n");

        if ('' === $lines) {
            return;
        }

        $output->line();
        $output->line($heading . ':');
        $output->line();

        foreach (explode("\n", $lines) as $line) {
            $output->line('' === $line ? '' : '    ' . $line);
        }
    }

    /**
     * The parts of a server database that `new` writes into the compose file
     * and the Dockerfile (#96), from the same stubs. When the compose file
     * has a database service, crest prints a note in place of the service.
     * Without a compose file, the defaults of DbProvider apply: 127.0.0.1 and
     * the default port, as for PHP on the host in `new`.
     *
     * @param array<string, string> $values
     */
    private function server(DatabaseChoice $database, Output $output, array $values, ?string $compose): void
    {
        if (false === $database->hasService()) {
            return;
        }

        if (null === $compose) {
            $output->line();
            $output->line(
                sprintf(
                    'The project has no compose file. PHP needs %s, and the defaults of DbProvider connect to '
                    . '127.0.0.1, port %s.',
                    (new DatabaseFiles($database))->extension(),
                    $values['databasePort']
                )
            );

            return;
        }

        $file = basename($compose);

        if (true === in_array(DatabaseChoice::SERVICE, ComposeFile::services($compose), true)) {
            $output->line();
            $output->line(
                sprintf(
                    "%s has a service '%s' already, so crest prints no service. DbProvider connects to it.",
                    $file,
                    DatabaseChoice::SERVICE
                )
            );
        } else {
            $this->lines($output, sprintf('Add the service and its volume to %s', $file), $values['databaseService']);
        }

        $this->lines($output, sprintf('Add to the app service of %s', $file), $values['dependsOn']);
        $this->lines(
            $output,
            'Add to the Dockerfile of the app service, after apt-get update',
            $values['databaseInstall']
        );
    }
}
