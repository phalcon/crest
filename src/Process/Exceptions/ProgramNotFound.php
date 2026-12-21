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

namespace Crest\Process\Exceptions;

use function sprintf;

/**
 * The program is not an executable file, or no folder of the PATH has it.
 */
final class ProgramNotFound extends Exception
{
    public function __construct(string $program)
    {
        parent::__construct(sprintf("'%s' was not found; install it or add it to the PATH", $program));
    }
}
