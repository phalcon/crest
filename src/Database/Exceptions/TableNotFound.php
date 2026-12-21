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

use function sprintf;

/**
 * The database of the `db` service has no table or view with the name. A
 * null schema is the default schema of the connection.
 */
final class TableNotFound extends Exception
{
    public function __construct(string $table, ?string $schema = null)
    {
        parent::__construct(
            null === $schema
                ? sprintf("table '%s' was not found in the database of the 'db' service", $table)
                : sprintf("table '%s' was not found in the schema '%s' of the 'db' service", $table, $schema)
        );
    }
}
