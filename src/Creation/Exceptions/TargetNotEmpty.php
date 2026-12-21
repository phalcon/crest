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

namespace Crest\Creation\Exceptions;

use function sprintf;

/**
 * The target of `crest new` has files, and --force is not given.
 */
final class TargetNotEmpty extends Exception
{
    public function __construct(string $target)
    {
        parent::__construct(sprintf('%s exists and is not empty; pass --force to write into it', $target));
    }
}
