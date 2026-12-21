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
 * The user gives both the argument and the option of a OneOf rule.
 */
final class ArgumentAndOptionGiven extends Exception
{
    public function __construct(string $argument, string $option)
    {
        parent::__construct(sprintf('give <%s> or --%s, not both', $argument, $option));
    }
}
