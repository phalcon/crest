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
 * A table name gives no usable class name.
 */
final class TableGivesNoClass extends Exception
{
    public function __construct(string $table)
    {
        parent::__construct(sprintf(
            "'%s' gives no usable class name; expected a table name like 'users' or 'user_profiles'",
            $table
        ));
    }
}
