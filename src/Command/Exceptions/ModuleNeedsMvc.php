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

use function sprintf;

/**
 * --module was given in a project that has no modules: only an MVC project
 * has them (#12).
 */
final class ModuleNeedsMvc extends Exception
{
    public function __construct(string $command, string $flavor)
    {
        parent::__construct(
            sprintf("%s --module needs the 'mvc' flavor; this project has the '%s' flavor", $command, $flavor)
        );
    }
}
