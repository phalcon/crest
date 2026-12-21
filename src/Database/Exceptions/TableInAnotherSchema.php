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

use function implode;

/**
 * The table is not in the schema of its name, but other schemas of
 * models.schema have it (#86). The error that the table was not found is the
 * previous error.
 */
final class TableInAnotherSchema extends Exception
{
    /**
     * @param list<string> $names The names of the table in the other schemas
     */
    public function __construct(TableNotFound $previous, array $names)
    {
        parent::__construct($previous->getMessage() . '; did you mean ' . implode(', ', $names) . '?', 0, $previous);
    }
}
