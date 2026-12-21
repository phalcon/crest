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
 * A path that is not a folder (it does not exist, or it is a file): where a
 * program must run, or where the walk up to crest.php starts.
 */
final class NotADirectory extends Exception
{
    public function __construct(string $directory)
    {
        parent::__construct(sprintf('%s is not a directory', $directory));
    }
}
