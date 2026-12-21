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
 * The name of a controller ends with the suffix, so the class has it two
 * times.
 */
final class ControllerSuffixTwice extends Exception
{
    public function __construct(string $name, string $class, string $suffix)
    {
        parent::__construct(sprintf(
            "'%s' gives %s, with '%s' twice; type the name without '%s'",
            $name,
            $class,
            $suffix,
            $suffix
        ));
    }
}
