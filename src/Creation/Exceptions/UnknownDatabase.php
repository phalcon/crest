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

namespace Crest\Creation\Exceptions;

use function sprintf;

/**
 * The given database is not a choice of crest.
 */
final class UnknownDatabase extends Exception
{
    public function __construct(string $given)
    {
        parent::__construct(
            sprintf("unknown database '%s'; expected none, mariadb, mysql, pgsql or sqlite", $given)
        );
    }
}
