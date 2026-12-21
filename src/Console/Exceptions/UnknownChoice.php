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

namespace Crest\Console\Exceptions;

use function sprintf;

/**
 * A value is not one of the values of a Choices rule.
 */
final class UnknownChoice extends Exception
{
    public function __construct(string $name, string $value, string $expected)
    {
        parent::__construct(sprintf("unknown %s '%s'; expected %s", $name, $value, $expected));
    }
}
