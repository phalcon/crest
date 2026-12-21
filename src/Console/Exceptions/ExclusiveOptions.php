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
 * The user gives both options of an Excludes rule.
 */
final class ExclusiveOptions extends Exception
{
    public function __construct(string $first, string $second)
    {
        parent::__construct(sprintf('pass --%s or --%s, not both', $first, $second));
    }
}
