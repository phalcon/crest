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

namespace Crest\Generator\MicroHandler\Exceptions;

use function sprintf;

/**
 * The name of a handler is only the suffix, one or two times, in any case.
 * Without the suffix, no name is left, and the handler has no prefix of its
 * own.
 */
final class HandlerWithoutName extends Exception
{
    public function __construct(string $name, string $class, string $suffix)
    {
        parent::__construct(sprintf(
            "'%s' gives %s, with no name before '%s'; type a name like 'Users'",
            $name,
            $class,
            $suffix
        ));
    }
}
