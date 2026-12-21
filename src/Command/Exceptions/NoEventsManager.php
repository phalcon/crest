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

use Phalcon\Events\Manager;

/**
 * The bootstrap registers no events manager, so there are no listeners to
 * list.
 */
final class NoEventsManager extends Exception
{
    public function __construct()
    {
        parent::__construct(
            'the bootstrap registers no ' . Manager::class . '; without one there are no listeners to list'
        );
    }
}
