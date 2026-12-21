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
 * Two columns of a table give one property name.
 */
final class ColumnsShareAProperty extends Exception
{
    public function __construct(string $first, string $column, string $table, string $name)
    {
        parent::__construct(sprintf(
            "columns '%s' and '%s' of table '%s' give the same property %s; "
            . 'give one of them another name with --property',
            $first,
            $column,
            $table,
            $name
        ));
    }
}
