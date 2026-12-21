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

use function implode;
use function sprintf;

/**
 * models.schema of crest.php has a value, and the db service is SQLite,
 * which has no schemas.
 */
final class ModelsSchemaOnSqlite extends Exception
{
    /**
     * @param list<string> $schemas
     */
    public function __construct(array $schemas)
    {
        parent::__construct(sprintf(
            "crest.php: models.schema is '%s', but SQLite has no schemas; remove the key",
            implode(', ', $schemas)
        ));
    }
}
