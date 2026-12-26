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

namespace Crest\Generator\MicroHandler;

use Crest\Generator\Handler\HandlerName;
use Crest\Generator\MicroHandler\Exceptions\HandlerSuffixTwice;
use Crest\Generator\MicroHandler\Exceptions\HandlerWithoutName;

use function strcasecmp;
use function strlen;
use function substr;

/**
 * The name rule of a handler of a Phalcon Micro application. make:handler
 * uses it to print the prefix of the handler.
 */
final class MicroHandlerName
{
    /**
     * The end of the name of each handler class.
     */
    public const SUFFIX = 'Handler';

    /**
     * The prefix of the routes of the handler, after two checks of the name.
     * Both stop the command before it writes a file. The messages name what
     * the user typed.
     *
     * The class must have a name before the suffix: `Handler` alone gives
     * no prefix of its own, only the `/` of the seed handler. The same is true
     * for the suffix two times, in any case (`handler` gives handlerHandler):
     * without the suffix, no name is left. The part before the suffix must
     * not end in the suffix, in any case: `Usershandler` gives
     * UsershandlerHandler.
     *
     * The prefix is `/` and the words of that part (HandlerName::dashed()):
     * UserProfilesHandler gives `/user-profiles`. Micro calls the class by
     * its name, not through a dispatcher, so the words do not have to give
     * the class again: usersHandler gives `/users`.
     */
    public static function prefix(string $name, string $class): string
    {
        $stem = substr($class, 0, -strlen(self::SUFFIX));

        if ('' === $stem || 0 === strcasecmp($stem, self::SUFFIX)) {
            throw new HandlerWithoutName($name, $class, self::SUFFIX);
        }

        if (true === HandlerName::repeats($stem, self::SUFFIX)) {
            throw new HandlerSuffixTwice($name, $class, self::SUFFIX);
        }

        return '/' . HandlerName::dashed($stem);
    }
}
