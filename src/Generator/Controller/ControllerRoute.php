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

namespace Crest\Generator\Controller;

use Crest\Generator\Controller\Exceptions\ControllerNotRoutable;
use Crest\Generator\Controller\Exceptions\ControllerSuffixTwice;
use Crest\Generator\Handler\HandlerName;

use function strlen;
use function substr;

/**
 * The URL rule of an MVC controller. make:controller and make:scaffold use it,
 * because no URL reaches a controller that the dispatcher cannot find.
 */
final class ControllerRoute
{
    /**
     * The end of the name of each controller class.
     */
    public const SUFFIX = 'Controller';

    /**
     * The URL segment of the controller with the default routes, after two
     * checks of the name. Both stop the command before it writes a file. The
     * messages name what the user typed.
     *
     * The part of the class name before the suffix must not end in the
     * suffix, in any case: `Usercontroller` gives UsercontrollerController.
     *
     * The segment is the name of the handler (HandlerName):
     * UserProfilesController gives `user-profiles`. `users` gives
     * usersController, but the URL /users looks for UsersController.
     */
    public static function of(string $name, string $class): string
    {
        $stem = substr($class, 0, -strlen(self::SUFFIX));

        if (true === HandlerName::repeats($stem, self::SUFFIX)) {
            throw new ControllerSuffixTwice($name, $class, self::SUFFIX);
        }

        return HandlerName::of($stem) ?? throw new ControllerNotRoutable($name, $class);
    }
}
