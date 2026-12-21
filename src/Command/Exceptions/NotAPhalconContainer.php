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
 * The bootstrap gives an object that is not a Phalcon container.
 */
final class NotAPhalconContainer extends Exception
{
    public function __construct(string $class)
    {
        parent::__construct($class . ' is not a Phalcon container');
    }
}
