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

namespace Crest\Console\Parsing\Exceptions;

use function sprintf;

/**
 * A required argument comes after an optional argument.
 */
final class RequiredAfterOptional extends Exception
{
    public function __construct(string $name, string $optional)
    {
        parent::__construct(sprintf("required argument '%s' cannot follow optional argument '%s'", $name, $optional));
    }
}
