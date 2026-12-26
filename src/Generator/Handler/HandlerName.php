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

namespace Crest\Generator\Handler;

use function array_map;
use function implode;
use function preg_replace;
use function preg_split;
use function str_ends_with;
use function strtolower;

/**
 * The rule of the Phalcon dispatcher for the name of a handler: a controller
 * of MVC, a task of CLI. The dispatcher makes the class from the name, so a
 * generator writes only a class that the dispatcher can find.
 */
final class HandlerName
{
    /**
     * The words of the stem: `-` before each ASCII uppercase letter except
     * the first, in lowercase. UserProfiles gives `user-profiles`. The words
     * do not have to give the stem again: of() checks that, and a Micro
     * handler uses them as its prefix with no check.
     */
    public static function dashed(string $stem): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $stem) ?? $stem);
    }

    /**
     * The name that the dispatcher maps back to the stem (the class without
     * its suffix), or null when no name does.
     *
     * The name is the words of the stem (dashed()). The dispatcher makes the
     * stem again from it (camelize()). `users` gives null, because the name
     * `users` gives Users.
     */
    public static function of(string $stem): ?string
    {
        $name = self::dashed($stem);

        if ('' === $name || $stem !== self::camelize($name)) {
            return null;
        }

        return $name;
    }

    /**
     * Whether the stem ends in the suffix, in any case: `Usercontroller` and
     * the suffix Controller give UsercontrollerController.
     */
    public static function repeats(string $stem, string $suffix): bool
    {
        return str_ends_with(strtolower($stem), strtolower($suffix));
    }

    /**
     * The rule of the dispatcher (AbstractDispatcher::toCamelCase() in Phalcon
     * v5 and v6): split at `-` and `_`, make the first letter of each part
     * uppercase, and join the parts.
     */
    private static function camelize(string $name): string
    {
        return implode('', array_map('ucfirst', preg_split('/[_-]+/', $name) ?: []));
    }
}
