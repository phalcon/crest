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

namespace Crest\Project\Exceptions;

use Throwable;

/**
 * The boot() method of the front controller failed. The error of the project
 * is the previous error.
 */
final class BootFailed extends Exception
{
    public function __construct(Throwable $previous)
    {
        parent::__construct('the project failed to boot: ' . $previous->getMessage(), 0, $previous);
    }
}
