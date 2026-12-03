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

namespace Crest\Project;

use Crest\Console\Exceptions\Exception;
use Phalcon\Contracts\Container\Service\Collection;
use Phalcon\DataMapper\Pdo\Connection;
use Phalcon\Db\Adapter\AdapterInterface;
use Phalcon\Di\DiInterface;
use Throwable;

use function get_debug_type;
use function sprintf;

/**
 * The database connection of a project: the `db` service of its container.
 * In an MVC project, a Phalcon\Db adapter in the DI (adapter()). In an ADR
 * project, a DataMapper connection (connection(), #84).
 *
 * crest makes no connection of its own. The models and the repositories of
 * the project use the `db` service, so a table that crest reads through it is
 * a table that they read. Bootstrap boots the front controller that crest.php
 * names.
 */
final class Database
{
    private const SERVICE = 'db';

    public static function adapter(Config $config): AdapterInterface
    {
        $container = Bootstrap::container($config);

        if (false === $container instanceof DiInterface) {
            throw new Exception(
                sprintf(
                    '%s is not a Phalcon DI container; make:model needs the DI of an MVC project',
                    get_debug_type($container)
                )
            );
        }

        if (false === $container->has(self::SERVICE)) {
            throw new Exception(
                "the project container has no 'db' service; add a database with crest make:database <driver> "
                . '(mariadb, mysql, pgsql or sqlite), or register a Phalcon database adapter as db'
            );
        }

        // Phalcon connects when it makes the adapter. The message and the
        // previous exception stay, as in Bootstrap; --trace prints both.
        try {
            $adapter = $container->getShared(self::SERVICE);
        } catch (Throwable $exception) {
            throw new Exception("the 'db' service failed: " . $exception->getMessage(), previous: $exception);
        }

        if (false === $adapter instanceof AdapterInterface) {
            throw new Exception(
                sprintf("the 'db' service is %s, not a Phalcon database adapter", get_debug_type($adapter))
            );
        }

        return $adapter;
    }

    /**
     * The DataMapper connection of an ADR project: the `db` service, as
     * `crest new --database` registers it (#84). The connection connects at
     * its first query.
     */
    public static function connection(Config $config): Connection
    {
        $container = Bootstrap::container($config);

        if (false === $container instanceof Collection) {
            throw new Exception(
                sprintf(
                    '%s is not a Phalcon container; make:repository needs the container of an ADR project',
                    get_debug_type($container)
                )
            );
        }

        if (false === $container->has(self::SERVICE)) {
            throw new Exception(
                "the project container has no 'db' service; add a database with crest make:database <driver> "
                . '(mariadb, mysql, pgsql or sqlite), or register a Phalcon\DataMapper\Pdo\Connection with the '
                . 'alias db'
            );
        }

        try {
            $connection = $container->get(self::SERVICE);
        } catch (Throwable $exception) {
            throw new Exception("the 'db' service failed: " . $exception->getMessage(), previous: $exception);
        }

        if (false === $connection instanceof Connection) {
            throw new Exception(
                sprintf(
                    "the 'db' service is %s, not a Phalcon\DataMapper\Pdo\Connection",
                    get_debug_type($connection)
                )
            );
        }

        return $connection;
    }
}
