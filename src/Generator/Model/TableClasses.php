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

namespace Crest\Generator\Model;

use Crest\Contracts\Project\Exceptions\ProjectThrowable;
use Crest\Generator\Model\Exceptions\TablesGiveOneClass;
use Crest\Project\ClassName;

use function array_diff;
use function array_filter;
use function array_keys;
use function array_map;
use function array_unique;
use function in_array;
use function sort;
use function str_contains;
use function strtolower;

use const SORT_STRING;

/**
 * The class of a table (#53): the line of models.classes in crest.php, else
 * ClassName::fromTable(). Two tables of two schemas that give one class stop
 * (#86).
 */
final class TableClasses
{
    /**
     * @param array<string, string>       $classes     models.classes: the table and its class
     * @param SchemaNames                 $schemaNames The schemas, for the table part of a name
     * @param array<string, list<string>> $byClass     The names of withTables(), by the class of each name in
     *                                                 lowercase (#86)
     */
    public function __construct(
        private readonly array $classes,
        private readonly SchemaNames $schemaNames,
        private readonly array $byClass = [],
    ) {
    }

    /**
     * The line of models.classes, else ClassName::fromTable() of the table
     * part of the name, which stops for a table that gives no usable class.
     *
     * A table of another schema with no line stops when another name of
     * withTables() gives the same class, without regard to case (#86). The
     * table of the default schema, or a table with a line, keeps the class,
     * so the message names only the name of the call. With no such table in
     * the group, one line fixes the clash, so the message names each name
     * with a schema.
     */
    public function classOf(string $table): string
    {
        if (true === isset($this->classes[$table])) {
            return $this->classes[$table];
        }

        $class = ClassName::fromTable($this->schemaNames->tableOf($table));

        if (false === str_contains($table, '.')) {
            return $class;
        }

        $group = $this->byClass[strtolower($class)] ?? [];

        // MySQL with lower_case_table_names lists billing.payments, and finds
        // it for billing.Payments: then the name is the listed name. When the
        // name is listed, a name in another case is another table
        // (PostgreSQL).
        if (false === in_array($table, $group, true)) {
            foreach ($group as $name) {
                if (strtolower($name) === strtolower($table)) {
                    $table = $name;
                }
            }
        }

        if ([] === array_diff($group, [$table])) {
            return $class;
        }

        $group = array_unique([...$group, $table]);

        sort($group, SORT_STRING);

        $keeps = array_filter(
            $group,
            fn (string $name): bool => false === str_contains($name, '.') || isset($this->classes[$name])
        );
        $named = [] === $keeps ? $group : [$table];

        throw new TablesGiveOneClass($group, $class, $named);
    }

    /**
     * The tables of models.classes, as strings: for the notes of --all
     * (ModelTables), for config:show, and for the old files of make:model
     * (#71).
     *
     * @return list<string>
     */
    public function mapped(): array
    {
        return array_map(static fn (int | string $table): string => (string) $table, array_keys($this->classes));
    }

    /**
     * The names of the tables of the database (#86): ModelTables and
     * ForeignKeys give them. classOf() uses them to find two tables that give
     * one class. A name that gives no class is not in the map: classOf()
     * stops for it.
     *
     * @param list<string> $names
     */
    public function withTables(array $names): self
    {
        $byClass = [];

        foreach ($names as $name) {
            try {
                $class = $this->classes[$name] ?? ClassName::fromTable($this->schemaNames->tableOf($name));
            } catch (ProjectThrowable) {
                continue;
            }

            $byClass[strtolower($class)][] = $name;
        }

        return new self($this->classes, $this->schemaNames, $byClass);
    }
}
