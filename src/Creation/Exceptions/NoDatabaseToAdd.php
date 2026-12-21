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

/**
 * make:database was given no database (none).
 */
final class NoDatabaseToAdd extends Exception
{
    public function __construct()
    {
        parent::__construct('no database to add; choose mariadb, mysql, pgsql or sqlite');
    }
}
