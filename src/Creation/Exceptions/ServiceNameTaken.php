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

use Crest\Creation\DatabaseChoice;

use function sprintf;

/**
 * The service of the docker runtime has the name of the database service:
 * compose would have one service for two.
 */
final class ServiceNameTaken extends Exception
{
    public function __construct()
    {
        parent::__construct(
            sprintf(
                "the service '%s' is the name of the database service; choose another service name",
                DatabaseChoice::SERVICE
            )
        );
    }
}
