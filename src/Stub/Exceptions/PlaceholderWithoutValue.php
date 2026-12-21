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
 * A placeholder of the stub has no value. A published copy can keep a placeholder
 * that crest no longer sends.
 */
final class PlaceholderWithoutValue extends Exception
{
    public function __construct(string $path, string $placeholder)
    {
        parent::__construct(sprintf('%s has no value for %s', $path, $placeholder));
    }
}
