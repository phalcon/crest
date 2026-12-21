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
 * The user gives an option without the option that a Needs rule asks for.
 */
final class OptionNeedsOption extends Exception
{
    public function __construct(string $option, string $needed)
    {
        parent::__construct(sprintf('--%s is only for --%s', $option, $needed));
    }
}
