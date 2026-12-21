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

use Crest\Contracts\Database\Schemas;
use Crest\Generator\Model\Exceptions\ModelsSchemaOnSqlite;
use Crest\Generator\Model\Exceptions\SchemaNotInModels;
use Phalcon\Db\Adapter\AdapterInterface;

use function count;
use function in_array;
use function str_contains;
use function strpos;
use function substr;

/**
 * The schemas of models.schema (#69, #86): one schema or a list of schemas.
 * The first is the default schema. A name with no schema is a table of the
 * default schema, and a table of another schema is <schema>.<table>
 * (name()). The reads get the schema of a name through schemaOf(), and its
 * table through tableOf().
 */
final class SchemaNames implements Schemas
{
    /**
     * @param list<string> $schemas models.schema: the schemas, the first is the default; empty for no key
     */
    public function __construct(private readonly array $schemas)
    {
    }

    /**
     * Stops when models.schema has a value and the db service is SQLite,
     * which has no schemas (spec 3.4). The check needs the adapter, so it
     * runs after the boot.
     */
    public function checkSchema(AdapterInterface $adapter): void
    {
        if ([] !== $this->schemas && 'sqlite' === $adapter->getType()) {
            throw new ModelsSchemaOnSqlite($this->schemas);
        }
    }

    /**
     * Two schemas or more (#86). Then the reads use getReferencedSchema() for
     * the schema of a key. One schema, or no key, gives the reads of #69.
     */
    public function isList(): bool
    {
        return 1 < count($this->schemas);
    }

    /**
     * The name of a table of a schema (#86): the table for the default
     * schema, else <schema>.<table>. A null schema is the default schema of
     * the connection.
     */
    public function name(?string $schema, string $table): string
    {
        return null === $schema || $schema === $this->schema() ? $table : $schema . '.' . $table;
    }

    /**
     * The name of a name that the user types (#86): <default>.<table> is the
     * table. Stops when the name has a schema that models.schema does not
     * have: the list gives the schemas of the project. The compare keeps the
     * case, because PostgreSQL keeps it.
     */
    public function nameOf(string $name): string
    {
        if (false === str_contains($name, '.')) {
            return $name;
        }

        $schema = $this->schemaOf($name);

        if (false === in_array($schema, $this->schemas, true)) {
            throw new SchemaNotInModels($schema, $name);
        }

        return $this->name($schema, $this->tableOf($name));
    }

    /**
     * The default schema: the first schema of models.schema, or null for the
     * default schema of the connection.
     */
    public function schema(): ?string
    {
        return $this->schemas[0] ?? null;
    }

    /**
     * The schema of a name: the text before the first dot of
     * <schema>.<table>, else the default schema (#86).
     */
    public function schemaOf(string $name): ?string
    {
        $dot = strpos($name, '.');

        return false === $dot ? $this->schema() : substr($name, 0, $dot);
    }

    /**
     * The schemas of models.schema, in the order of the file. Empty for no
     * key.
     *
     * @return list<string>
     */
    public function schemas(): array
    {
        return $this->schemas;
    }

    /**
     * The table of a name: the text after the first dot of <schema>.<table>,
     * else the name.
     */
    public function tableOf(string $name): string
    {
        $dot = strpos($name, '.');

        return false === $dot ? $name : substr($name, $dot + 1);
    }
}
