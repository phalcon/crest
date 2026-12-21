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

/**
 * The names of make:model (#53): the class of a table, and the property of a
 * column of a table.
 *
 * - The class: the line of models.classes in crest.php, else
 *   ClassName::fromTable().
 * - The property, in this order: --property (only for the table of a run for
 *   one table), the PropertyName attribute in the base of the table, the
 *   camelCase rule when models.camelCase is true, the column.
 *
 * ModelCommand makes one ModelNames for each run, and gives it the names in
 * the bases (withStored()). ModelTables and ModelRelations get the names
 * here, so the relations use the property names of both tables.
 *
 * ModelNames holds four parts: ModelSettings (the models key),
 * SchemaNames (the schemas and the names of the tables of each schema),
 * TableClasses (the class of a table) and ColumnProperties (the property of a
 * column). Each with*() method gives a new ModelNames with a new part.
 *
 * @phpstan-import-type Names from ModelTypes
 */
final class ModelNames
{
    private function __construct(
        public readonly ModelSettings $settings,
        public readonly SchemaNames $schemaNames,
        public readonly TableClasses $tableClasses,
        public readonly ColumnProperties $columnProperties,
    ) {
    }

    /**
     * Checks the models key of crest.php (spec 3.1), before crest boots the
     * project. Config gives the key as the file has it, so a bad key stops
     * only make:model.
     */
    public static function of(mixed $models): self
    {
        $settings    = ModelSettingsReader::read($models);
        $schemaNames = new SchemaNames($settings->schemas);

        return new self(
            $settings,
            $schemaNames,
            new TableClasses($settings->classes, $schemaNames),
            new ColumnProperties($settings->camelCase, $settings->getSet)
        );
    }

    /**
     * The table has a base that crest cannot read. Each name of the table
     * stops with the reason, so a relation that needs a name is skipped.
     */
    public function withFailed(string $table, ModelThrowable | StubThrowable $error): self
    {
        return new self(
            $this->settings,
            $this->schemaNames,
            $this->tableClasses,
            $this->columnProperties->withFailed($table, $error)
        );
    }

    /**
     * The names of --property for the table of a run for one table.
     *
     * @param array<array-key, string> $given The column and its name. PHP makes a numeric column an integer key.
     */
    public function withGiven(string $table, array $given): self
    {
        return new self(
            $this->settings,
            $this->schemaNames,
            $this->tableClasses,
            $this->columnProperties->withGiven($table, $given)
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
        return new self(
            $this->settings,
            $this->schemaNames,
            $this->tableClasses,
            $this->columnProperties->withStored($table, $stored, $file)
        );
    }

    /**
     * The names of the tables of the database (#86): ModelTables and
     * ForeignKeys give them. TableClasses::classOf() uses them to find two
     * tables that give one class. A name that gives no class is not in the
     * map: classOf() stops for it.
     *
     * @param list<string> $names
     */
    public function withTables(array $names): self
    {
        return new self(
            $this->settings,
            $this->schemaNames,
            $this->tableClasses->withTables($names),
            $this->columnProperties
        );
    }
}
