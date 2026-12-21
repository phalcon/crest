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
 * The container gives an object that is not an events manager for the name of
 * the events manager.
 */
final class EventsManagerReplaced extends Exception
{
    public function __construct()
    {
        parent::__construct(Manager::class . ' resolved to something else');
    }
}
