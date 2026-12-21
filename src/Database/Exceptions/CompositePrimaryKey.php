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

namespace Crest\Database\Exceptions;

use function sprintf;

/**
 * The primary key of the table has more than one column, and the command
 * needs one column.
 */
final class CompositePrimaryKey extends Exception
{
    /**
     * @param string $command The command that needs the key, e.g. make:scaffold
     */
    public function __construct(string $table, string $command)
    {
        parent::__construct(sprintf(
            "table '%s' has a composite primary key; %s needs one column",
            $table,
            $command
        ));
    }
}
