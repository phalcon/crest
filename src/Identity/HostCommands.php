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

namespace Crest\Identity;

/**
 * The lists of the hand-off protocol: the commands that a global crest runs
 * itself, and the commands that run on the host.
 */
final class HostCommands
{
    /**
     * The host commands that run docker compose on the host. The launcher
     * that `crest new` writes (./crest) runs these on the host too, and
     * LauncherTest holds the launcher to this list.
     */
    public const COMPOSE = ['down', 'install', 'up'];

    /**
     * The commands that need no vendor/ of the project: `new` and `init`
     * write crest.php, and the COMPOSE commands run before composer
     * install. A global crest runs them itself, and passes the other
     * commands to the crest of the project.
     *
     * A closed set: the global crest and the crest of the project can be
     * different versions. A change here is a change of the hand-off
     * protocol (HandOff::PROTOCOL).
     */
    public const HOST = [...self::COMPOSE, 'init', 'new'];

    /**
     * The commands that run on the host also with a docker runtime: `serve`
     * and its alias start PHP's built-in server, which must listen on the
     * host (A8). Part of the hand-off protocol, as HOST is.
     */
    public const ON_HOST = ['serve', 'server'];
}
