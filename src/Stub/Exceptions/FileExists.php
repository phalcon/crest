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
 * The file that crest must write exists, and --force is not given.
 */
final class FileExists extends Exception
{
    public function __construct(string $file)
    {
        parent::__construct(sprintf('%s already exists; pass --force to overwrite', $file));
    }
}
