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

namespace Crest\Project\Exceptions;

use function sprintf;

/**
 * A table name gives a class name that PHP reserves.
 */
final class ReservedClassName extends Exception
{
    public function __construct(string $table, string $class)
    {
        parent::__construct(sprintf("'%s' gives the class %s, but PHP reserves that name", $table, $class));
    }
}
