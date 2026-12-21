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
 * The definition has an option with this name already.
 */
final class OptionAlreadyDeclared extends Exception
{
    /**
     * @param string $flag The name with its dashes: `--name` or `-x`.
     */
    public function __construct(string $flag)
    {
        parent::__construct(sprintf("option '%s' is already declared", $flag));
    }
}
