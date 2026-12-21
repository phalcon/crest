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
 * The `db` service of an MVC project is not a Phalcon database adapter.
 */
final class NotAnAdapter extends Exception
{
    public function __construct(mixed $service)
    {
        parent::__construct(
            sprintf(
                "the 'db' service is %s, not a Phalcon database adapter",
                get_debug_type($service)
            )
        );
    }
}
