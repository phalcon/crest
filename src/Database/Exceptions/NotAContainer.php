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

namespace Crest\Database\Exceptions;

use function get_debug_type;
use function sprintf;

/**
 * The front controller of the project gave a container that is not a
 * Phalcon container. make:repository needs the container of an ADR project.
 */
final class NotAContainer extends Exception
{
    public function __construct(mixed $container)
    {
        parent::__construct(
            sprintf(
                '%s is not a Phalcon container; make:repository needs the container of an ADR project',
                get_debug_type($container)
            )
        );
    }
}
