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

namespace Crest\Generator\Action\Exceptions;

use function sprintf;

/**
 * A static segment of a route comes after a placeholder.
 */
final class SegmentAfterPlaceholder extends Exception
{
    public function __construct(string $segment, string $route)
    {
        parent::__construct(sprintf(
            "'%s' cannot follow a placeholder; arguments come last, so write the route as '%s'",
            $segment,
            $route
        ));
    }
}
