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
 * A template engine was given for a flavor with no views.
 */
final class FlavorHasNoViews extends Exception
{
    public function __construct(string $flavor)
    {
        parent::__construct(sprintf("the '%s' flavor has no views; remove --template-engine", $flavor));
    }
}
