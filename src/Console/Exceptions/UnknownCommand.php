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
 * No command has the name. When the name starts with the prefix of a
 * package that is not installed, the message names the package.
 */
final class UnknownCommand extends Exception
{
    public function __construct(string $name, ?string $package)
    {
        $message = sprintf("unknown command '%s'", $name);

        parent::__construct(null === $package ? $message : sprintf('%s; provided by %s', $message, $package));
    }
}
