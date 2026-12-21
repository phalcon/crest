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
 * A column that a relation needs has no usable property name.
 */
final class NoUsableProperty extends Exception
{
    public function __construct(string $column, string $table)
    {
        parent::__construct(sprintf("column '%s' of table '%s' has no usable property name", $column, $table));
    }
}
