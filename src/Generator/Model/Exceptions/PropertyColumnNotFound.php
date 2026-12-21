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
 * A column of --property is not a column of the table. The hint names
 * the column with another case, or is empty.
 */
final class PropertyColumnNotFound extends Exception
{
    public function __construct(string $table, string $column, string $hint)
    {
        parent::__construct(sprintf("--property: table '%s' has no column '%s'%s", $table, $column, $hint));
    }
}
