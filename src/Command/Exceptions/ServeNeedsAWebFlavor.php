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

namespace Crest\Command\Exceptions;

use Crest\Project\Layout;

use function sprintf;

/**
 * serve runs the web server of PHP. A flavor with no web side (#12) has
 * nothing for it to serve, so crest names the command that runs a task.
 */
final class ServeNeedsAWebFlavor extends Exception
{
    public function __construct(string $flavor)
    {
        parent::__construct(
            sprintf(
                "serve does not support the '%s' flavor of this project: it has no web server; "
                . 'run a task with php %s main',
                $flavor,
                Layout::CLI_SCRIPT
            )
        );
    }
}
