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

namespace Crest\Generator\Scaffold\Exceptions;

use function sprintf;

/**
 * The property of a column gives the name of a method of the model.
 * Form::bind() calls set<Name>() on the model, and Form::getValue() calls
 * get<Name>().
 */
final class PropertyGivesAModelMethod extends Exception
{
    public function __construct(string $column, string $property, string $table)
    {
        parent::__construct(sprintf(
            "column '%s' gives the property '%s', and Phalcon\\Mvc\\Model has a method with that name; "
            . 'give it another name with make:model %s --property=%s=<name>',
            $column,
            $property,
            $table,
            $column
        ));
    }
}
