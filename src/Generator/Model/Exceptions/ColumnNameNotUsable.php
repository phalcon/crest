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

use Crest\Generator\Model\PropertyChecks;

use function sprintf;

/**
 * The property name of a column by the rule is not usable, or is the name
 * of a property of the Phalcon model.
 */
final class ColumnNameNotUsable extends Exception
{
    public function __construct(string $column, string $table, string $name, bool $model)
    {
        parent::__construct(sprintf(
            "column '%s' of table '%s'%s %s; give it %s with --property=\"%s=<name>\"",
            $column,
            $table,
            $name === $column ? '' : sprintf(" gives '%s' with camelCase, which", $name),
            true === $model ? PropertyChecks::MODEL : 'is not a usable property name',
            true === $model ? 'another name' : 'one',
            $column
        ));
    }
}
