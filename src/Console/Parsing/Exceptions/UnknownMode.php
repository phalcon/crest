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
 * An option spec has a mode that does not exist.
 */
final class UnknownMode extends Exception
{
    public function __construct(string $mode)
    {
        parent::__construct(sprintf("unknown option mode '=%s'", $mode));
    }
}
