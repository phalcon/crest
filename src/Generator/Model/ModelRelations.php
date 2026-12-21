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

use Crest\Contracts\Generator\Model\ModelTypes;
use Crest\Database\ForeignKeys;
use Phalcon\Db\ReferenceInterface;

use function count;
use function implode;
use function sprintf;

/**
 * The relations of a model that make:model writes (#51): a belongsTo() for
 * each foreign key of the table, and a hasMany() for each foreign key of a
 * table that points to this table.
 *
 * The related class is in the namespace of the `model` path, also when crest
 * did not write its model yet. The keys come from the schema of the run
 * (models.schema, #69), or from the default schema of the connection. A key
 * to a table of another schema gives a skipped line, and no hasMany() on the
 * other side (spec 3.6). Before cphalcon 5.24.1 and phalcon/phalcon 6.0.0,
 * SQLite gives one reference for each column of a composite key, so there
 * each column gives one relation (#87). Identical keys give one relation.
 *
 * The class and the property names come from ModelNames (#53): fields has the
 * property names of the table, referenced the property names of the related
 * table.
 *
 * A relation whose key has a RelationAlias attribute in the base keeps the
 * alias of that attribute (RelationAliases). A relation that crest cannot
 * write is not in `relations`. `skipped` has one line for it, with the
 * reason. The developer can give it an alias with an attribute, or add it in
 * the model. `dropped` has one line for each attribute that the next base
 * does not have.
 *
 * @phpstan-import-type Relation from ModelTypes
 */
final class ModelRelations
{
    /**
     * @param list<Relation> $relations belongsTo() first, then hasMany(), each sorted by alias
     * @param list<string>   $skipped   One line for each relation that crest skips, sorted
     * @param list<string>   $dropped   One line for each attribute that crest drops, sorted
     */
    private function __construct(
        public readonly array $relations,
        public readonly array $skipped,
        public readonly array $dropped,
    ) {
    }

    /**
     * The relations of the table. An alias of an attribute in the base that
     * crest cannot write stops crest, with the file and the line of the
     * attribute (spec 3.4).
     *
     * @param ForeignKeys     $keys    The foreign keys of the database, read one time (#52)
     * @param RelationContext $context The names, the namespace, the properties of the table, and the
     *                                 attributes in its base
     */
    public static function of(ForeignKeys $keys, string $table, RelationContext $context): self
    {
        $builder = new RelationBuilder($context);
        $drafts  = [];

        foreach (self::unique($keys->of($table)) as $reference) {
            $drafts[] = $builder->draft(RelationBuilder::BELONGS_TO, $table, $reference, '');
        }

        // The model of the other schema is not a model of the run, so crest
        // writes no relation to it.
        foreach (self::unique($keys->elsewhere($table)) as $reference) {
            $drafts[] = $builder->draft(
                RelationBuilder::BELONGS_TO,
                $table,
                $reference,
                '',
                // With a list of schemas (#86), the key points to a schema
                // that the list does not have.
                true === $context->names->schemaNames->isList()
                    ? sprintf(
                        'the schema %s is not in models.schema',
                        $context->names->schemaNames->schemaOf($reference->getReferencedTable())
                    )
                    : sprintf('the table %s is in another schema', $reference->getReferencedTable())
            );
        }

        foreach ($keys->tables() as $other) {
            $references = [];

            foreach (self::unique($keys->of($other)) as $reference) {
                if ($table === $reference->getReferencedTable()) {
                    $references[] = $reference;
                }
            }

            foreach ($references as $reference) {
                // More than one key to this table: the alias of each key
                // makes the aliases different.
                $by = 1 < count($references) ? 'By' . RelationBuilder::keyAlias($reference, $context->names) : '';

                $drafts[] = $builder->draft(RelationBuilder::HAS_MANY, $other, $reference, $by);
            }
        }

        [$relations, $skipped, $dropped] = RelationChecks::checked($drafts, $context->stored, $context->file);

        return new self($relations, $skipped, $dropped);
    }

    /**
     * The references with no repeat: the database can have two foreign keys
     * with the same columns and the same target, and they are one relation
     * (decision 8). They are the same, so the last one stays.
     *
     * @param array<array-key, ReferenceInterface> $references
     *
     * @return array<string, ReferenceInterface>
     */
    private static function unique(array $references): array
    {
        $unique = [];

        foreach ($references as $reference) {
            $unique[sprintf(
                '%s -> %s(%s)',
                implode(', ', $reference->getColumns()),
                $reference->getReferencedTable(),
                implode(', ', $reference->getReferencedColumns())
            )] = $reference;
        }

        return $unique;
    }
}
