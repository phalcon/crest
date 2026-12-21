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
 * proc_open() cannot create the process.
 */
final class ProgramNotStarted extends Exception
{
    public function __construct(string $program)
    {
        parent::__construct(sprintf('could not start %s', $program));
    }
}
