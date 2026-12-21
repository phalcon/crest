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

use function sprintf;

/**
 * A pair of --property of make:model has no name after the column.
 */
final class PropertyWithoutName extends Exception
{
    public function __construct(string $column)
    {
        parent::__construct(sprintf("--property: '%s' has no name; use column=name", $column));
    }
}
