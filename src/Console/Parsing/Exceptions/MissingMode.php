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
 * An option spec has `=` and no mode after it.
 */
final class MissingMode extends Exception
{
    public function __construct(string $spec)
    {
        parent::__construct(sprintf("option spec '%s=' is missing a mode", $spec));
    }
}
