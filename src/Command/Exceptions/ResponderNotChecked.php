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

namespace Crest\Command\Exceptions;

use LogicException;

use function sprintf;

/**
 * A direct call of make:action gives a responder that the rules did not
 * check. It is an error in the code that calls the command, not of the user.
 */
final class ResponderNotChecked extends LogicException
{
    public function __construct(string $responder)
    {
        parent::__construct(
            sprintf("responder '%s' was not checked; make:action runs through the kernel", $responder)
        );
    }
}
