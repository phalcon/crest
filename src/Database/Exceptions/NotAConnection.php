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

use function get_debug_type;
use function sprintf;

/**
 * The `db` service of an ADR project is not a DataMapper connection.
 */
final class NotAConnection extends Exception
{
    public function __construct(mixed $service)
    {
        parent::__construct(
            sprintf(
                "the 'db' service is %s, not a Phalcon\\DataMapper\\Pdo\\Connection",
                get_debug_type($service)
            )
        );
    }
}
