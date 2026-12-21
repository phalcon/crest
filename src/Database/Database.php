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

namespace Crest\Database;

use Crest\Database\Exceptions\DbServiceFailed;
use Crest\Database\Exceptions\NoAdapterService;
use Crest\Database\Exceptions\NoConnectionService;
use Crest\Database\Exceptions\NotAConnection;
use Crest\Database\Exceptions\NotAContainer;
use Crest\Database\Exceptions\NotADiContainer;
use Crest\Database\Exceptions\NotAnAdapter;
use Crest\Project\Bootstrap;
use Crest\Project\Config;
use Phalcon\Contracts\Container\Service\Collection;
use Phalcon\DataMapper\Pdo\Connection;
use Phalcon\Db\Adapter\AdapterInterface;
use Phalcon\Di\DiInterface;
use Throwable;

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
            throw new NotADiContainer($container);
        }

        if (false === $container->has(self::SERVICE)) {
            throw new NoAdapterService();
        }

        // Phalcon connects when it makes the adapter. The message and the
        // previous exception stay, as in Bootstrap; --trace prints both.
        try {
            $adapter = $container->getShared(self::SERVICE);
        } catch (Throwable $exception) {
            throw new DbServiceFailed($exception);
        }

        if (false === $adapter instanceof AdapterInterface) {
            throw new NotAnAdapter($adapter);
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
            throw new NotAContainer($container);
        }

        if (false === $container->has(self::SERVICE)) {
            throw new NoConnectionService();
        }

        try {
            $connection = $container->get(self::SERVICE);
        } catch (Throwable $exception) {
            throw new DbServiceFailed($exception);
        }

        if (false === $connection instanceof Connection) {
            throw new NotAConnection($connection);
        }

        return $connection;
    }
}
