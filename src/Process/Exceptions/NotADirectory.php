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
 * The folder where the program must run does not exist.
 */
final class NotADirectory extends Exception
{
    public function __construct(string $directory)
    {
        parent::__construct(sprintf('%s is not a directory', $directory));
    }
}
