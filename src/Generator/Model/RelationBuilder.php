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
use Crest\Contracts\Project\Exceptions\ProjectThrowable;
use Crest\Contracts\Stub\Exceptions\StubThrowable;
use Crest\Generator\Model\Exceptions\AliasTaken;
use Crest\Project\ClassName;
use Phalcon\Db\ReferenceInterface;

use function array_map;
use function array_values;
use function count;
use function implode;
use function in_array;
use function preg_match;
use function sprintf;
use function strtolower;

/**
 * One relation of a model (#51), after checks 0 to 2 of spec 3.3, with the
 * class and the property names of ModelNames (#53), and the alias of a
 * RelationAlias attribute in the base (spec 3.4).
 *
 * @phpstan-import-type Draft from ModelTypes
 * @phpstan-import-type Relation from ModelTypes
 */
final class RelationBuilder
{
    public const BELONGS_TO = 'belongs-to';

    public const HAS_MANY = 'has-many';

    public function __construct(private readonly RelationContext $context)
    {
    }

    /**
     * The alias of a belongsTo() (spec 3.2): the key column without `_id`, as
     * fromTable() joins a name (`customer_id` gives Customer). If the key has
     * more than one column, or the column gives no name, the alias comes from
     * the name of the referenced table (`customers` gives Customers), with no
     * schema (#86). A line of `models.classes` does not change it. An alias
     * is not a class name, so a reserved word is a correct alias.
     */
    public static function keyAlias(ReferenceInterface $reference, ModelNames $names): string
    {
        $keys = array_values($reference->getColumns());

        if (1 === count($keys) && 1 === preg_match('/(.+)_id\z/i', $keys[0], $match)) {
            $alias = ClassName::studly($match[1]);

            if (1 === preg_match(ClassName::PATTERN, $alias)) {
                return $alias;
            }
        }

        return ClassName::studly($names->schemaNames->tableOf($reference->getReferencedTable()));
    }

    /**
     * What the alias clashes with: 'a property', or, with models.getSet,
     * 'a getter' when the alias is the name part of a getter (#70, spec 3.4).
     * Phalcon gives the related records through get<Alias>(), and a getter of
     * the base would hide them. Phalcon finds an alias and a method without
     * regard to case. Null for no clash.
     *
     * @param list<string> $properties The property names of the table
     */
    private static function clash(string $alias, array $properties, bool $getSet): ?string
    {
        $alias = strtolower($alias);

        if (true === in_array($alias, array_map('strtolower', $properties), true)) {
            return 'a property';
        }

        $getters = array_map(
            static fn (string $property): string => strtolower(ClassName::studly($property)),
            $properties
        );

        return true === $getSet && true === in_array($alias, $getters, true) ? 'a getter' : null;
    }

    /**
     * A relation that crest skips, with the reason.
     *
     * @param Relation $relation
     *
     * @return Draft
     */
    private static function skip(array $relation, string $reason): array
    {
        return ['relation' => $relation, 'reason' => $reason];
    }

    /**
     * One relation, after checks 0 to 2 of spec 3.3. A key with an attribute
     * in the base gets the alias of that attribute (spec 3.4).
     *
     * @param string      $by   The end of the alias of a hasMany() when more than one key points to the table
     * @param string|null $skip The reason to skip the relation before the checks, or null
     *
     * @return Draft
     */
    public function draft(
        string $kind,
        string $keyTable,
        ReferenceInterface $reference,
        string $by,
        ?string $skip = null
    ): array {
        $names      = $this->context->names;
        $stored     = $this->context->stored;
        $belongsTo  = self::BELONGS_TO === $kind;
        $keys       = array_values($reference->getColumns());
        $referenced = array_values($reference->getReferencedColumns());
        $relation   = [
            'kind'       => $kind,
            'fields'     => $belongsTo ? $keys : $referenced,
            'class'      => '',
            'referenced' => $belongsTo ? $referenced : $keys,
            'alias'      => '',
            'key'        => sprintf(
                '%s %s(%s) -> %s(%s)',
                $belongsTo ? 'belongsTo' : 'hasMany',
                $keyTable,
                implode(', ', $keys),
                $reference->getReferencedTable(),
                implode(', ', $referenced)
            ),
        ];

        if (null !== $skip) {
            return self::skip($relation, $skip);
        }

        // SQLite accepts `REFERENCES customers` with no column. Before cphalcon
        // 5.24.1 and phalcon/phalcon 6.0.0, Phalcon gives null for the column
        // (#87). crest does not find the primary key of the table itself. A
        // new project requires the releases with the fix, but an existing
        // project can have an older Phalcon (#100).
        if (true === in_array(null, $referenced, true)) {
            return self::skip($relation, 'the key does not name the referenced columns');
        }

        // The class and the property names of both tables (#53). A table
        // that gives no class, a related base that crest cannot read, or a
        // column with no usable property name skips the relation.
        try {
            $class      = $names->tableClasses->classOf($belongsTo ? $reference->getReferencedTable() : $keyTable);
            $keyNames   = array_map(
                static fn (string $column): string => $names->columnProperties->fieldOf($keyTable, $column),
                $keys
            );
            $otherNames = array_map(
                static fn (string $column): string => $names->columnProperties->fieldOf(
                    $reference->getReferencedTable(),
                    $column
                ),
                $referenced
            );
        } catch (ModelThrowable | ProjectThrowable | StubThrowable $exception) {
            return self::skip($relation, $exception->getMessage());
        }

        $rules                  = $belongsTo ? self::keyAlias($reference, $names) : $class . $by;
        $relation['fields']     = $belongsTo ? $keyNames : $otherNames;
        $relation['class']      = '\\' . $this->context->namespace . '\\' . $class;
        $relation['referenced'] = $belongsTo ? $otherNames : $keyNames;
        $relation['alias']      = $stored[$relation['key']]['alias'] ?? $rules;

        $clash = self::clash($relation['alias'], $this->context->properties, $names->settings->getSet);

        if (null === $clash) {
            return ['relation' => $relation, 'reason' => null];
        }

        // A skip removes the relation from the base, and the code that uses
        // the alias stops working. So an alias of an attribute stops crest,
        // and the base does not change.
        if (true === isset($stored[$relation['key']])) {
            throw new AliasTaken(
                $this->context->file,
                $stored[$relation['key']]['line'],
                $relation['alias'],
                $relation['key'],
                $clash
            );
        }

        return self::skip($relation, sprintf('the alias %s has the name of %s', $relation['alias'], $clash));
    }
}
