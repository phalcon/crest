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

use Throwable;

/**
 * The container failed to make the `db` service: for example, Phalcon cannot
 * connect. The error of the container is the previous error.
 */
final class DbServiceFailed extends Exception
{
    public function __construct(Throwable $previous)
    {
        parent::__construct("the 'db' service failed: " . $previous->getMessage(), 0, $previous);
    }
}
