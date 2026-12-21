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

use Crest\Creation\DatabaseSetup;

use function sprintf;

/**
 * The container of the project has a `db` service, and the project has no
 * DbProvider of crest: make:database adds none.
 */
final class DbServiceExists extends Exception
{
    public function __construct()
    {
        parent::__construct(
            sprintf(
                "the project container has a 'db' service already; make:database adds no %s",
                DatabaseSetup::PROVIDER
            )
        );
    }
}
