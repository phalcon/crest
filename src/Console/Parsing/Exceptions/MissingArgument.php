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
 * The tokens do not give a required argument.
 */
final class MissingArgument extends Exception
{
    public function __construct(string $name)
    {
        parent::__construct(sprintf("missing required argument '%s'", $name));
    }
}
