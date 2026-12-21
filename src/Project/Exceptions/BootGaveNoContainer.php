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

namespace Crest\Project\Exceptions;

use function sprintf;

/**
 * The boot() method of the front controller did not return an object.
 */
final class BootGaveNoContainer extends Exception
{
    public function __construct(string $class)
    {
        parent::__construct(sprintf('%s::boot() did not return a container', $class));
    }
}
