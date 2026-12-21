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

namespace Crest\Contracts\Database;

/**
 * The schemas of models.schema and the names of their tables (#86), for the
 * reads of the database. A name is <schema>.<table>, or the table for the
 * default schema.
 *
 * @internal For the readers of the database and SchemaNames.
 */
interface Schemas
{
    /**
     * Two schemas or more.
     */
    public function isList(): bool;

    /**
     * The name of a table of a schema: the table for the default schema,
     * else <schema>.<table>. A null schema is the default schema of the
     * connection.
     */
    public function name(?string $schema, string $table): string;

    /**
     * The default schema, or null for the default schema of the connection.
     */
    public function schema(): ?string;

    /**
     * The schema of a name: the text before the first dot, else the default
     * schema.
     */
    public function schemaOf(string $name): ?string;

    /**
     * The schemas, in the order of models.schema. Empty for no key.
     *
     * @return list<string>
     */
    public function schemas(): array;

    /**
     * The table of a name: the text after the first dot, else the name.
     */
    public function tableOf(string $name): string;
}
