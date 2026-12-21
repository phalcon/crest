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

namespace Crest\HandOff\Exceptions;

/**
 * composer.json gives an absolute vendor-dir or bin-dir, and the runtime is
 * docker: the folder is outside the bind mount of the container.
 */
final class DockerNeedsRelativeDirs extends Exception
{
    public function __construct()
    {
        parent::__construct('the docker runtime needs a relative vendor-dir and bin-dir in composer.json');
    }
}
