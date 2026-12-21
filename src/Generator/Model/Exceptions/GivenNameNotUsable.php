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

use Crest\Generator\Model\ModelNames;

use function sprintf;

/**
 * A name of --property is not a usable property name, or is the name of a
 * property of the Phalcon model.
 */
final class GivenNameNotUsable extends Exception
{
    public function __construct(string $column, string $name, bool $model)
    {
        parent::__construct(sprintf(
            "--property: '%s' gives '%s', which %s",
            $column,
            $name,
            true === $model ? ModelNames::MODEL : 'is not a usable property name'
        ));
    }
}
