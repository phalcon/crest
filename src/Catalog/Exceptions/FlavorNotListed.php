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

namespace Crest\Catalog\Exceptions;

use function sprintf;

/**
 * The stub lists have no list for the flavor.
 */
final class FlavorNotListed extends Exception
{
    public function __construct(string $flavor)
    {
        parent::__construct(sprintf("no stub list for the flavor '%s'", $flavor));
    }
}
