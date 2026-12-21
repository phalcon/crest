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

namespace Crest\Generator\Model\Exceptions;

use Phalcon\Mvc\Model;

use function sprintf;

/**
 * A name of --property gives a getter or a setter that the Phalcon model
 * has.
 */
final class GivenNameHasAMethod extends Exception
{
    public function __construct(string $name, string $method)
    {
        parent::__construct(sprintf(
            "--property: '%s' gives the method %s(), which %s has",
            $name,
            $method,
            Model::class
        ));
    }
}
