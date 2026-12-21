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

namespace Crest\Generator\Controller\Exceptions;

use function sprintf;

/**
 * The dispatcher cannot find the controller from a URL.
 */
final class ControllerNotRoutable extends Exception
{
    public function __construct(string $name, string $class)
    {
        parent::__construct(sprintf(
            "'%s' gives %s, which the dispatcher cannot find from a URL; use a name like 'Users'",
            $name,
            $class
        ));
    }
}
