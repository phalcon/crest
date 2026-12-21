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
 * A token names an option that the definition does not declare.
 */
final class UnknownOption extends Exception
{
    /**
     * @param string $flag The name with its dashes: `--name` or `-x`.
     */
    public function __construct(string $flag)
    {
        parent::__construct(sprintf("unknown option '%s'", $flag));
    }
}
