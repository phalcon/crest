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

use Crest\Console\Exceptions\Exception;
use PDOException;
use Phalcon\Db\Adapter\AdapterInterface;

use function array_diff;
use function array_map;
use function array_unique;
use function array_values;
use function count;
use function implode;
use function in_array;
use function sort;
use function sprintf;
use function str_starts_with;
use function strtolower;

use const SORT_STRING;

/**
 * The tables that make:model --all writes (#52, spec 3.2): the tables of the
 * database, with no views, no internal tables of SQLite, and no tables of
 * --exclude. With --views (#88), the views too. With models.schema (#69), the
 * tables and the views are those of the schema. With a list of schemas (#86),
 * they are those of each schema, and a table of a schema that is not the
 * default is <schema>.<table>. Each table gets its class here, before crest
 * writes a file. A table that gives no class, or that gives the class of
 * another table, fails: crest writes the other tables, and lists the failed
 * tables at the end.
 */
final class ModelTables
{
    private const INTERNAL = 'Note: %s is a SQLite table; --all writes no models for it';

    private const MAPPED = 'Note: models.classes names the table %s, which the database does not have';

    private const VIEW = 'Note: %s is a view; --all writes no models for views';

    /**
     * @param array<string, string> $classes The table and its class, for each table that crest writes
     * @param array<string, string> $failed  The table and the reason, for each table that fails the
     *                                       class check
     * @param list<string>          $notes   One line for each --exclude name that is a view or an SQLite
     *                                       table, and for each line of models.classes that names a
     *                                       table that the database does not have
     * @param list<string>          $names   The tables of $classes and $failed, sorted by name
     */
    private function __construct(
        public readonly array $classes,
        public readonly array $failed,
        public readonly array $notes,
        private readonly array $names,
    ) {
    }

    /**
     * The names of the tables and of the views of each schema of
     * models.schema (#86), by ModelNames::name(). With no key, those of the
     * default schema of the connection. MySQL and PostgreSQL also list the
     * views as tables, SQLite does not.
     *
     * @return array{list<string>, list<string>} The tables, and the views
     */
    public static function listed(AdapterInterface $adapter, ModelNames $names): array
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

                throw new Exception(
                    sprintf("the schema '%s' cannot be read: %s", $schema, $exception->getMessage()),
                    previous: $exception
                );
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
     * The tables of the database for --all. A name of --exclude that the
     * database does not have stops crest before it writes a file: with a
     * typo, crest would write the table that the user wants to skip.
     *
     * @param list<string> $exclude   The names of --exclude, without spaces
     * @param ModelNames   $names     The classes of models.classes (#53)
     * @param bool         $withViews --views: the views get models too (#88)
     */
    public static function of(
        AdapterInterface $adapter,
        array $exclude,
        ModelNames $names,
        bool $withViews = false
    ): self {
        // A name of --exclude with a schema that the list does not have
        // stops before a read: with a typo, crest would write the table. The
        // name <default>.<table> is the table (#86).
        $exclude = array_map(static fn (string $name): string => $names->nameOf($name), $exclude);

        [$listed, $views] = self::listed($adapter, $names);

        $tables = self::filtered($adapter, $listed, $views);

        // MySQL and PostgreSQL also list the views as tables, SQLite does
        // not. So the views come from listViews() on each driver.
        if (true === $withViews) {
            $tables = [...$tables, ...$views];
        }

        $notes   = [];
        $unknown = [];

        foreach (array_unique($exclude) as $name) {
            if (true === in_array($name, $tables, true)) {
                continue;
            }

            if (true === in_array($name, $views, true)) {
                $notes[] = sprintf(self::VIEW, $name);
            } elseif (true === in_array($name, $listed, true)) {
                // A listed name that is not a table and not a view is an
                // internal table of SQLite.
                $notes[] = sprintf(self::INTERNAL, $name);
            } else {
                $unknown[] = $name;
            }
        }

        if ([] !== $unknown) {
            throw new Exception(
                '--exclude: the database has no table ' . implode(', ', $unknown)
                . self::hint($unknown, [...$listed, ...$views])
            );
        }

        // A line of models.classes for a name that the database does not
        // have is a note, not a stop: the map stays in crest.php after a
        // table is dropped (#53, spec 3.2).
        foreach ($names->mapped() as $table) {
            if (false === in_array($table, $listed, true) && false === in_array($table, $views, true)) {
                $notes[] = sprintf(self::MAPPED, $table) . self::hint([$table], [...$listed, ...$views]);
            }
        }

        $tables = array_diff($tables, $exclude);

        sort($tables, SORT_STRING);

        [$classes, $failed] = self::classes($tables, $names->withTables([...$listed, ...$views]));

        return new self($classes, $failed, $notes, $tables);
    }

    /**
     * The tables of the database, with no views and no internal tables of
     * SQLite, for the questions of guide.
     *
     * @return list<string>
     */
    public static function tables(AdapterInterface $adapter, ModelNames $names): array
    {
        [$listed, $views] = self::listed($adapter, $names);

        return self::filtered($adapter, $listed, $views);
    }

    /**
     * The class of each table (spec 3.2, step 4). Two or more tables with the
     * same class all fail, so the result does not depend on the order of the
     * database. PHP and the file systems of macOS and Windows ignore case, so
     * the check ignores case too.
     *
     * @param list<string> $tables Sorted by name
     * @param ModelNames   $names  The classes of models.classes (#53)
     *
     * @return array{array<string, string>, array<string, string>} The classes, and the failed tables
     */
    private static function classes(array $tables, ModelNames $names): array
    {
        $classes = [];
        $failed  = [];
        $same    = [];

        foreach ($tables as $table) {
            try {
                $classes[$table] = $names->classOf($table);
            } catch (Exception $exception) {
                $failed[$table] = $exception->getMessage();

                continue;
            }

            $same[strtolower($classes[$table])][] = $table;
        }

        foreach ($same as $group) {
            if (1 === count($group)) {
                continue;
            }

            // The reason names each class: users and USERS give Users and
            // USERS, which PHP sees as the same class.
            $distinct = [];

            foreach ($group as $table) {
                $distinct[$classes[$table]] = $classes[$table];
            }

            $named  = array_values($distinct);
            $reason = 1 === count($named)
                ? sprintf('the tables %s give the same class %s', Sentence::join($group), $named[0])
                : sprintf(
                    'the tables %s give the classes %s, which PHP sees as the same class',
                    Sentence::join($group),
                    Sentence::join($named)
                );

            foreach ($group as $table) {
                $failed[$table] = $reason;

                unset($classes[$table]);
            }
        }

        return [$classes, $failed];
    }

    /**
     * The listed names without the views and the internal tables of SQLite.
     *
     * @param list<string> $listed
     * @param list<string> $views
     *
     * @return list<string>
     */
    private static function filtered(AdapterInterface $adapter, array $listed, array $views): array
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
     * A hint for each --exclude name or line of models.classes that differs
     * from a name of the database only in case (#52, #53). MySQL on macOS and
     * Windows, and PostgreSQL for a name with no quotes, keep a name in
     * another case.
     *
     * @param list<string>  $unknown The names that the database does not have
     * @param array<string> $names   The tables and the views of the database
     */
    private static function hint(array $unknown, array $names): string
    {
        $lower = [];

        foreach ($names as $name) {
            $lower[strtolower($name)] = $name;
        }

        $hints = [];

        foreach ($unknown as $name) {
            if (true === isset($lower[strtolower($name)])) {
                $hints[] = $lower[strtolower($name)];
            }
        }

        return [] === $hints ? '' : '; did you mean ' . implode(', ', $hints) . '?';
    }

    /**
     * The tables of $classes and $failed, sorted by name (SORT_STRING).
     *
     * @return list<string>
     */
    public function names(): array
    {
        return $this->names;
    }
}
