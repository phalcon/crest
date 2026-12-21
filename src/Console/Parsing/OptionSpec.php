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

use Crest\Console\Parsing\Exceptions\Exception;

use function explode;
use function sprintf;
use function str_contains;

/**
 * Reads the spec of an option: `name`, `name|s`, `name=s`, `name=s?` or
 * `name=l`.
 *
 * @internal For the console core. A command calls Definition::option().
 */
final class OptionSpec
{
    public static function parse(string $spec, string $description = '', mixed $default = null): Option
    {
        $mode = OptionMode::None;

        if (true === str_contains($spec, '=')) {
            [$spec, $suffix] = explode('=', $spec, 2);

            // OptionMode::None is backed by '', so tryFrom('') would silently
            // turn the malformed spec 'name=' into a flag.
            if ('' === $suffix) {
                throw new Exception(sprintf("option spec '%s=' is missing a mode", $spec));
            }

            $mode = OptionMode::tryFrom($suffix)
                ?? throw new Exception(sprintf("unknown option mode '=%s'", $suffix));
        }

        $short = null;
        if (true === str_contains($spec, '|')) {
            [$spec, $short] = explode('|', $spec, 2);
        }

        return new Option($spec, $short, $mode, $default, $description);
    }
}
