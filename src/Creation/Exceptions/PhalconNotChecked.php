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

namespace Crest\Creation\Exceptions;

use LogicException;

use function sprintf;

/**
 * A direct call of `crest new` gives a Phalcon version that the rules did
 * not check. It is an error in the code that calls the command, not of the
 * user.
 */
final class PhalconNotChecked extends LogicException
{
    public function __construct(string $variant)
    {
        parent::__construct(sprintf("phalcon '%s' was not checked; new runs through the kernel", $variant));
    }
}
