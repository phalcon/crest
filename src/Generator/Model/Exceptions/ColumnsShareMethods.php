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
 * Two properties of a table give one getter and one setter: PHP method
 * names are not case-sensitive.
 */
final class ColumnsShareMethods extends Exception
{
    public function __construct(string $first, string $column, string $table, string $method)
    {
        parent::__construct(sprintf(
            "columns '%s' and '%s' of table '%s' give the same methods get%s() and set%s(); "
            . 'give one of them another name with --property',
            $first,
            $column,
            $table,
            $method,
            $method
        ));
    }
}
