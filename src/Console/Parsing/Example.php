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

namespace Crest\Console\Parsing;

/**
 * One example of a command line. The line has no tool name. The comment can
 * be empty.
 *
 * @api
 */
final class Example
{
    public function __construct(
        public readonly string $line,
        public readonly string $comment,
    ) {
    }
}
