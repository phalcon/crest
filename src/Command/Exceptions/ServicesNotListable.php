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

/**
 * The container cannot give the names of its services.
 */
final class ServicesNotListable extends Exception
{
    public function __construct(string $class)
    {
        parent::__construct($class . ' cannot list its services');
    }
}
