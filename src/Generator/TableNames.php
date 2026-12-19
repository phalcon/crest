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

namespace Crest\Generator;

use Phalcon\DataMapper\Pdo\Connection;

/**
 * The names of the tables of the database, through a DataMapper connection
 * (the `db` service of an ADR project, #84). No views, and no internal
 * tables of SQLite. DataMapper has the drivers mysql (also MariaDB), pgsql
 * and sqlite.
 */
final class TableNames
{
    private const MYSQL = 'SELECT TABLE_NAME FROM information_schema.TABLES '
        . "WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'";

    private const PGSQL = 'SELECT table_name FROM information_schema.tables '
        . "WHERE table_schema = current_schema() AND table_type = 'BASE TABLE'";

    // In LIKE, _ is any character, so the query escapes it.
    private const SQLITE = "SELECT name FROM sqlite_master WHERE type = 'table' "
        . "AND name NOT LIKE 'sqlite\\_%' ESCAPE '\\'";

    /**
     * @return list<string>
     */
    public static function of(Connection $connection): array
    {
        $query = match ($connection->getDriverName()) {
            'pgsql'  => self::PGSQL,
            'sqlite' => self::SQLITE,
            default  => self::MYSQL,
        };

        /** @var list<string> $names */
        $names = $connection->fetchColumn($query);

        return $names;
    }
}
