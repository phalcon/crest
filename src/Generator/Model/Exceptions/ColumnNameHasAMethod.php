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
 * The property name of a column by the rule gives a getter or a setter
 * that the Phalcon model has.
 */
final class ColumnNameHasAMethod extends Exception
{
    public function __construct(string $column, string $table, string $method)
    {
        parent::__construct(sprintf(
            "column '%s' of table '%s' gives the method %s(), which %s has; "
            . "give it another name with --property=\"%s=<name>\"",
            $column,
            $table,
            $method,
            Model::class,
            $column
        ));
    }
}
