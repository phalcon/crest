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

namespace Crest\Command\Guide;

use Crest\Commands;

use function basename;
use function preg_match;
use function strtr;

/**
 * The program at the start of the line that `crest guide` shows: the name
 * that runs crest for the user, where the user typed it.
 */
final class Program
{
    /**
     * A path from the root: `/...`, `\...`, or a drive, `C:\...` or `C:/...`.
     */
    private const ABSOLUTE = '#\A(?:[/\\\\]|[A-Za-z]:[/\\\\])#';

    /**
     * @param false|string $handOff  The variable of the hand-off of a global
     *                               crest (HandOff::VARIABLE), or false.
     * @param false|string $hostRoot The host folder that the launcher gives
     *                               (HandOff::ROOT_VARIABLE), or false.
     * @param string       $typed    The name of the program of this run
     *                               (`$_SERVER['argv'][0]`).
     */
    public static function name(false | string $handOff, false | string $hostRoot, string $typed): string
    {
        if ('' !== (string) $handOff) {
            return Commands::NAME;
        }

        if ('' !== (string) $hostRoot) {
            return './' . Commands::NAME;
        }

        if ('' === $typed) {
            return Commands::NAME;
        }

        // The shell gives the full path of a program that it found on the
        // PATH. The user typed only its name.
        if (1 === preg_match(self::ABSOLUTE, $typed)) {
            return basename(strtr($typed, '\\', '/'));
        }

        return $typed;
    }
}
