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

use Crest\Contracts\Database\Schemas;
use Crest\Database\Exceptions\SchemaNotRead;
use PDOException;
use Phalcon\Db\Adapter\AdapterInterface;

use function in_array;
use function str_starts_with;
use function strtolower;

/**
 * The tables and the views of the database: those of each schema of
 * models.schema (#86), else those of the default schema of the connection.
 * make:model and the questions of guide read them here.
 */
final class TableList
{
    /**
     * The listed names without the views and the internal tables of SQLite.
     * ModelTables::of() needs the listed names too, so it reads them one time
     * and calls this method.
     *
     * @param list<string> $listed
     * @param list<string> $views
     *
     * @return list<string>
     */
    public static function filtered(AdapterInterface $adapter, array $listed, array $views): array
    {
        $sqlite = 'sqlite' === $adapter->getType();
        $tables = [];

        foreach ($listed as $table) {
            // SQLite rejects a user table whose name starts with sqlite_, in
            // any case. On the other servers, it is a usual name.
            $internal = $sqlite && str_starts_with(strtolower($table), 'sqlite_');

            if (false === $internal && false === in_array($table, $views, true)) {
                $tables[] = $table;
            }
        }

        return $tables;
    }

    /**
     * The names of the tables and of the views of each schema of
     * models.schema (#86), by Schemas::name(). With no key, those of the
     * default schema of the connection. MySQL and PostgreSQL also list the
     * views as tables, SQLite does not.
     *
     * @return array{list<string>, list<string>} The tables, and the views
     */
    public static function listed(AdapterInterface $adapter, Schemas $names): array
    {
        $listed = [];
        $views  = [];

        foreach ([] === $names->schemas() ? [null] : $names->schemas() as $schema) {
            // MySQL and MariaDB throw for a schema that does not exist.
            // PostgreSQL gives no tables (spec 3.7). With no schema, the
            // error does not change.
            try {
                $found = $adapter->listTables($schema);
            } catch (PDOException $exception) {
                if (null === $schema) {
                    throw $exception;
                }

                throw new SchemaNotRead($exception, $schema);
            }

            foreach ($found as $table) {
                $listed[] = $names->name($schema, $table);
            }

            foreach ($adapter->listViews($schema) as $view) {
                $views[] = $names->name($schema, $view);
            }
        }

        return [$listed, $views];
    }

    /**
     * The tables of the database, with no views and no internal tables of
     * SQLite, for the questions of guide.
     *
     * @return list<string>
     */
    public static function tables(AdapterInterface $adapter, Schemas $names): array
    {
        [$listed, $views] = self::listed($adapter, $names);

        return self::filtered($adapter, $listed, $views);
    }
}
