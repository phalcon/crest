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

namespace Crest\Database\Exceptions;

use PDOException;

use function sprintf;

/**
 * The database cannot list the tables of a schema of models.schema. The
 * error of the database is the previous error.
 */
final class SchemaNotRead extends Exception
{
    public function __construct(PDOException $previous, string $schema)
    {
        parent::__construct(
            sprintf("the schema '%s' cannot be read: %s", $schema, $previous->getMessage()),
            0,
            $previous
        );
    }
}
