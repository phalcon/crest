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

namespace Crest\Tests\Support\Project;

use Phalcon\Container\Container;
use Phalcon\Events\Manager;

/**
 * One listener that is a callable array, not an object.
 */
final class CallableEventsFront
{
    public static function onBoot(): void
    {
    }

    public function boot(): Container
    {
        $events = new Manager();

        $events->attach('boot', [self::class, 'onBoot']);

        $container = new Container();
        $container->setInstance(Manager::class, $events, 'shared');

        return $container;
    }
}
