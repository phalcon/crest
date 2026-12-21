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

namespace Crest\Stub\Exceptions;

use function sprintf;

/**
 * PHP cannot make the folder.
 */
final class DirectoryNotCreated extends Exception
{
    public function __construct(string $directory)
    {
        parent::__construct(sprintf('could not create %s', $directory));
    }
}
