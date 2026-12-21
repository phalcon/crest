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

use Crest\Contracts\Generator\Model\Exceptions\ModelThrowable;
use Crest\Contracts\Generator\Model\ModelTypes;
use Crest\Contracts\Stub\Exceptions\StubThrowable;
use Crest\Generator\Model\Exceptions\ColumnsShareAProperty;
use Crest\Generator\Model\Exceptions\NoUsableProperty;
use Crest\Generator\Model\Exceptions\PropertyColumnNotFound;
use Crest\Project\ClassName;

use function array_keys;
use function in_array;
use function lcfirst;
use function sort;
use function sprintf;
use function strtolower;

/**
 * The property of a column of a table (#53), in this order: --property (only
 * for the table of a run for one table), the PropertyName attribute in the
 * base of the table, the camelCase rule when models.camelCase is true, the
 * column.
 *
 * The camelCase rule is ClassName::studly() with a lowercase first letter:
 * first_name gives firstName. The other letters do not change.
 *
 * @phpstan-import-type Names from ModelTypes
 */
final class ColumnProperties
{
    /**
     * @param bool                                        $camelCase models.camelCase: the camelCase rule
     * @param bool                                        $getSet    models.getSet: a getter and a setter for each
     *                                                               property (#70)
     * @param array<string, Names>                        $stored    The PropertyName attributes of each base, by
     *                                                               table
     * @param array<string, string>                       $files     The base of each table of $stored, for the
     *                                                               errors
     * @param array<string, array<array-key, string>>     $given     --property: the column and its name, by table
     * @param array<string, ModelThrowable|StubThrowable> $failed    The error, by table, of a base that crest
     *                                                               cannot read
     */
    public function __construct(
        private readonly bool $camelCase,
        private readonly bool $getSet,
        private readonly array $stored = [],
        private readonly array $files = [],
        private readonly array $given = [],
        private readonly array $failed = [],
    ) {
    }

    /**
     * A hint for a --property column that differs from a column of the table
     * only in case, as the hint of --exclude.
     *
     * @param list<string> $columns
     */
    private static function hint(string $column, array $columns): string
    {
        foreach ($columns as $candidate) {
            if (strtolower($candidate) === strtolower($column)) {
                return '; did you mean ' . $candidate . '?';
            }
        }

        return '';
    }

    /**
     * The PropertyName attributes of the next base of the table, column =>
     * name, in the order of the columns: each name of --property, and each
     * attribute of the base whose column the table still has (spec 3.3).
     *
     * @param list<string> $columns
     *
     * @return array<string, string>
     */
    public function attributes(string $table, array $columns): array
    {
        $attributes = [];

        foreach ($columns as $column) {
            $name = $this->given[$table][$column] ?? $this->stored[$table][$column]['name'] ?? null;

            if (null !== $name) {
                $attributes[$column] = $name;
            }
        }

        return $attributes;
    }

    /**
     * One line for each attribute of the base whose column the table no
     * longer has, sorted. crest drops the attribute (spec 3.3).
     *
     * @param list<string> $columns
     *
     * @return list<string>
     */
    public function dropped(string $table, array $columns): array
    {
        $dropped = [];

        foreach ($this->stored[$table] ?? [] as $column => $attribute) {
            if (false === in_array((string) $column, $columns, true)) {
                $dropped[] = sprintf(
                    "Dropped the property name %s of column '%s': the table has no such column",
                    $attribute['name'],
                    $column
                );
            }
        }

        sort($dropped);

        return $dropped;
    }

    /**
     * The property of a column for a relation (spec 3.4): propertyOf(), and
     * a stop for a name that is not usable. ModelRelations skips the relation
     * with the message.
     */
    public function fieldOf(string $table, string $column): string
    {
        $name = $this->propertyOf($table, $column);

        if (false === PropertyChecks::usable($name)) {
            throw new NoUsableProperty($column, $table);
        }

        return $name;
    }

    /**
     * The final property of each column of the table that crest writes,
     * column => name, in the order of the columns, after the checks of spec
     * 3.2: each column of --property is a column of the table, each name is
     * usable, and two columns do not give one name. PHP property names are
     * case-sensitive, so the last check is too.
     *
     * @param list<string> $columns
     *
     * @return array<string, string>
     */
    public function properties(string $table, array $columns): array
    {
        foreach (array_keys($this->given[$table] ?? []) as $column) {
            // PHP makes a numeric column an integer key.
            $column = (string) $column;

            if (false === in_array($column, $columns, true)) {
                throw new PropertyColumnNotFound($table, $column, self::hint($column, $columns));
            }
        }

        $checks     = new PropertyChecks($this->given, $this->stored, $this->files);
        $properties = [];
        $owners     = [];

        foreach ($columns as $column) {
            $name = $this->propertyOf($table, $column);

            $checks->name($table, $column, $name);

            if (true === isset($owners[$name])) {
                throw new ColumnsShareAProperty($owners[$name], $column, $table, $name);
            }

            $owners[$name]       = $column;
            $properties[$column] = $name;
        }

        if (true === $this->getSet) {
            $checks->methods($table, $properties);
        }

        return $properties;
    }

    /**
     * The property of one column, in the order of the class docblock. A
     * table whose base crest cannot read stops with the reason.
     */
    public function propertyOf(string $table, string $column): string
    {
        if (true === isset($this->failed[$table])) {
            throw $this->failed[$table];
        }

        return $this->given[$table][$column] ?? $this->stored[$table][$column]['name'] ?? $this->rule($column);
    }

    /**
     * The table has a base that crest cannot read. Each name of the table
     * stops with the reason, so a relation that needs a name is skipped.
     */
    public function withFailed(string $table, ModelThrowable | StubThrowable $error): self
    {
        $failed         = $this->failed;
        $failed[$table] = $error;

        return new self(
            $this->camelCase,
            $this->getSet,
            $this->stored,
            $this->files,
            $this->given,
            $failed
        );
    }

    /**
     * The names of --property for the table of a run for one table.
     *
     * @param array<array-key, string> $given The column and its name. PHP makes a numeric column an integer key.
     */
    public function withGiven(string $table, array $given): self
    {
        $all         = $this->given;
        $all[$table] = $given;

        return new self(
            $this->camelCase,
            $this->getSet,
            $this->stored,
            $this->files,
            $all,
            $this->failed
        );
    }

    /**
     * The PropertyName attributes of the base of the table (BaseFileParser),
     * and the base, for the errors about the attributes.
     *
     * @param Names $stored
     */
    public function withStored(string $table, array $stored, string $file): self
    {
        $all           = $this->stored;
        $files         = $this->files;
        $all[$table]   = $stored;
        $files[$table] = $file;

        return new self(
            $this->camelCase,
            $this->getSet,
            $all,
            $files,
            $this->given,
            $this->failed
        );
    }

    /**
     * The name of a column with no --property and no attribute.
     */
    private function rule(string $column): string
    {
        return true === $this->camelCase ? lcfirst(ClassName::studly($column)) : $column;
    }
}
