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

use LogicException;

use function sprintf;

/**
 * A rule names an argument that the command does not declare. It is an
 * error in the code of the command, not of the user.
 */
final class UndeclaredArgument extends LogicException
{
    public function __construct(string $name, string $command)
    {
        parent::__construct(sprintf("a rule names the argument '<%s>', which '%s' does not declare", $name, $command));
    }
}
