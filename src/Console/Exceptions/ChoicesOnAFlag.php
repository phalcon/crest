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
 * A Choices rule names an option that takes no value. It is an error in
 * the code of the command, not of the user.
 */
final class ChoicesOnAFlag extends LogicException
{
    public function __construct(string $name)
    {
        parent::__construct(sprintf("a Choices rule needs an option with a value: '--%s'", $name));
    }
}
