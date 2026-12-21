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

/**
 * The container of an ADR project has no `db` service.
 */
final class NoConnectionService extends Exception
{
    public function __construct()
    {
        parent::__construct(
            "the project container has no 'db' service; add a database with crest make:database <driver> "
            . '(mariadb, mysql, pgsql or sqlite), or register a Phalcon\\DataMapper\\Pdo\\Connection with the '
            . 'alias db'
        );
    }
}
