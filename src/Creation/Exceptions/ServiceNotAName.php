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

namespace Crest\Creation\Exceptions;

use function sprintf;

/**
 * The given service of the docker runtime is not a service name.
 */
final class ServiceNotAName extends Exception
{
    public function __construct(string $service)
    {
        parent::__construct(sprintf("'%s' is not a usable service name", $service));
    }
}
