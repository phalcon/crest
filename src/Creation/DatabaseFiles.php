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

use Crest\Stub\Stub;

use function dirname;
use function str_replace;
use function substr;

/**
 * What a database choice puts in a project: the values of the project stubs,
 * the files that no stub renders, the DbProvider stub and its arguments, and
 * the PDO extension.
 */
final class DatabaseFiles
{
    /**
     * The app service waits for the health check of the database. Thus
     * make:model can run right after `crest up`.
     */
    private const DEPENDS_ON = "    depends_on:\n"
        . '      ' . DatabaseChoice::SERVICE . ":\n"
        . "        condition: service_healthy\n";

    /**
     * The longest database name of MySQL and MariaDB. PostgreSQL cuts a
     * longer name to 63 characters itself.
     */
    private const NAME_LENGTH = 64;

    /**
     * The longest user name of MySQL.
     */
    private const USER_LENGTH = 32;

    public function __construct(private readonly DatabaseChoice $database)
    {
    }

    /**
     * The arguments of `new DbProvider(...)`. The SQLite provider gets the
     * project root, because DB_NAME is relative to it: in the front controller
     * $this->projectRoot, and with no front a variable of the project (#97).
     */
    public function arguments(string $root = '$this->projectRoot'): string
    {
        return DatabaseChoice::SQLITE === $this->database ? $root : '';
    }

    /**
     * The PDO extension of a server database, for the Dockerfile and for PHP
     * on the host. The php image has pdo_sqlite.
     */
    public function extension(): string
    {
        return match ($this->database) {
            DatabaseChoice::MARIADB, DatabaseChoice::MYSQL => 'pdo_mysql',
            DatabaseChoice::NONE, DatabaseChoice::SQLITE   => '',
            DatabaseChoice::PGSQL                          => 'pdo_pgsql',
        };
    }

    /**
     * The files that no stub renders, path => contents. An empty file is a
     * valid SQLite database. .gitignore keeps the database out of git, so
     * .gitkeep keeps its folder: SQLite cannot create a file in a folder that
     * does not exist.
     *
     * @return array<string, string>
     */
    public function files(): array
    {
        if (DatabaseChoice::SQLITE !== $this->database) {
            return [];
        }

        return [
            DatabaseChoice::SQLITE_FILE                        => '',
            dirname(DatabaseChoice::SQLITE_FILE) . '/.gitkeep' => '',
        ];
    }

    /**
     * The project stub of DbProvider. The two names share one file of each
     * family (#187), and the lines of the connection are a value (see
     * connection()). The SQLite provider gets the project root, because
     * DB_NAME is relative to it. Null for none.
     */
    public function provider(): ?string
    {
        return match ($this->database) {
            DatabaseChoice::MARIADB,
            DatabaseChoice::MYSQL,
            DatabaseChoice::PGSQL  => Stub::PROJECT_PREFIX . 'provider-db',
            DatabaseChoice::NONE   => null,
            DatabaseChoice::SQLITE => Stub::PROJECT_PREFIX . 'provider-db-sqlite',
        };
    }

    /**
     * The line of DbProvider in providers() of the front, before
     * DispatcherProvider. The SQLite provider gets the project root, because
     * DB_NAME is relative to it. Empty for none.
     */
    public function providerLine(): string
    {
        if (DatabaseChoice::NONE === $this->database) {
            return '';
        }

        return '            new DbProvider(' . $this->arguments() . "),\n";
    }

    /**
     * The use line of DbProvider in the front. Empty for none.
     */
    public function useLine(string $namespace): string
    {
        return DatabaseChoice::NONE === $this->database ? '' : 'use ' . $namespace . "\\DbProvider;\n";
    }

    /**
     * The values of the project stubs: the shared stubs (compose, Dockerfile,
     * .env, .gitignore) and the DbProvider stub, with its connection part.
     * Each value is empty for none, and a value that a choice does not use is
     * empty too. The compose service, the .env lines and the connection come
     * from project stubs of their own, so a team can publish one, for example
     * to change an image.
     *
     * @return array<string, string>
     */
    public function values(Stub $stub, string $project): array
    {
        $server = $this->database->hasService();
        $sqlite = DatabaseChoice::SQLITE === $this->database;
        $name   = str_replace('-', '_', $project);
        $values = [
            'adapter'             => $this->adapter(),
            'charset'             => $this->charset(),
            'connectionArguments' => $this->connectionArguments(),
            'dsnCharset'          => '' === $this->charset() ? '' : ';charset=utf8mb4',
            'dsnDriver'           => $this->dsnDriver(),
            'databaseFile'        => true === $sqlite ? DatabaseChoice::SQLITE_FILE : '',
            'databaseIgnore'      => true === $sqlite ? '/' . DatabaseChoice::SQLITE_FILE . "\n" : '',
            'databaseInstall'     => $this->install(),
            'databaseName'        => true === $server ? substr($name, 0, self::NAME_LENGTH) : '',
            'databasePort'        => $this->port(),
            'databaseUser'        => true === $server ? substr($name, 0, self::USER_LENGTH) : '',
            'dependsOn'           => true === $server ? self::DEPENDS_ON : '',
        ];

        return [
            ...$values,
            'databaseConnection' => $this->connection($stub, $values),
            'databaseEnv'        => $this->env($stub, $values),
            'databaseService'    => $this->service($stub, $project),
        ];
    }

    /**
     * The class of the adapter in Phalcon\Db\Adapter\Pdo.
     */
    private function adapter(): string
    {
        return match ($this->database) {
            DatabaseChoice::MARIADB, DatabaseChoice::MYSQL => 'Mysql',
            DatabaseChoice::NONE                           => '',
            DatabaseChoice::PGSQL                          => 'Postgresql',
            DatabaseChoice::SQLITE                         => 'Sqlite',
        };
    }

    /**
     * The charset line of the connection, for the MySQL adapter.
     */
    private function charset(): string
    {
        return match ($this->database) {
            DatabaseChoice::MARIADB,
            DatabaseChoice::MYSQL  => "            'charset'  => 'utf8mb4',\n",
            DatabaseChoice::NONE,
            DatabaseChoice::PGSQL,
            DatabaseChoice::SQLITE => '',
        };
    }

    /**
     * The connection part of DbProvider (#187): the lines from the class
     * comment to the values of the connection, for a server or a SQLite file.
     * Each family (MVC, CLI and Micro; ADR) has its own, and the list of the
     * flavor names it. The part of a name is <name>-connection. Empty for
     * none.
     *
     * @param array<string, string> $values
     */
    private function connection(Stub $stub, array $values): string
    {
        $provider = $this->provider();

        return null === $provider ? '' : $stub->render($provider . '-connection', $values);
    }

    /**
     * The variables that the ADR DbProvider gives to its Connection. Its
     * connection part sets them. A SQLite file has no user and no password.
     */
    private function connectionArguments(): string
    {
        return match ($this->database) {
            DatabaseChoice::MARIADB,
            DatabaseChoice::MYSQL,
            DatabaseChoice::PGSQL  => '$dsn, $username, $password',
            DatabaseChoice::NONE   => '',
            DatabaseChoice::SQLITE => '$dsn',
        };
    }

    /**
     * The driver at the start of a PDO DSN, for the DataMapper connection of
     * an ADR project (#84). MariaDB uses the MySQL driver.
     */
    private function dsnDriver(): string
    {
        return match ($this->database) {
            DatabaseChoice::MARIADB, DatabaseChoice::MYSQL => 'mysql',
            DatabaseChoice::NONE                           => '',
            DatabaseChoice::PGSQL                          => 'pgsql',
            DatabaseChoice::SQLITE                         => 'sqlite',
        };
    }

    /**
     * The .env lines, after a blank line. They do not depend on the runtime:
     * docker compose gives them to the app container, and PHP on the host
     * uses the defaults of DbProvider.
     *
     * @param array<string, string> $values
     */
    private function env(Stub $stub, array $values): string
    {
        $name = match ($this->database) {
            DatabaseChoice::MARIADB,
            DatabaseChoice::MYSQL,
            DatabaseChoice::PGSQL  => 'env-database',
            DatabaseChoice::NONE   => null,
            DatabaseChoice::SQLITE => 'env-sqlite',
        };

        return null === $name ? '' : "\n" . $stub->render(Stub::PROJECT_PREFIX . $name, $values);
    }

    /**
     * The lines of the Dockerfile that install the PDO extension, in the RUN
     * of the system packages. pdo_pgsql needs the headers of libpq.
     */
    private function install(): string
    {
        return match ($this->database) {
            DatabaseChoice::MARIADB, DatabaseChoice::MYSQL => "docker-php-ext-install pdo_mysql\n",
            DatabaseChoice::NONE, DatabaseChoice::SQLITE   => '',
            DatabaseChoice::PGSQL                          => "apt-get install -yq --no-install-recommends libpq-dev\n"
                . "docker-php-ext-install pdo_pgsql\n",
        };
    }

    private function port(): string
    {
        return match ($this->database) {
            DatabaseChoice::MARIADB, DatabaseChoice::MYSQL => '3306',
            DatabaseChoice::NONE, DatabaseChoice::SQLITE   => '',
            DatabaseChoice::PGSQL                          => '5432',
        };
    }

    /**
     * The compose service of a server database, after a blank line, with its
     * named volume. The service gets its values from .env, so the stub has
     * only {{ project }}.
     */
    private function service(Stub $stub, string $project): string
    {
        if (false === $this->database->hasService()) {
            return '';
        }

        return "\n" . $stub->render(
            Stub::PROJECT_PREFIX . 'compose-' . $this->database->value,
            ['project' => $project]
        );
    }
}
