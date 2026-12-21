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

namespace Crest\Tests\Support\Project;

use Phalcon\Db\Adapter\Pdo\Sqlite;

/**
 * An SQLite adapter that lists the table customers, but does not find it. A
 * test with it shows that make:model --all fails only that table when crest
 * cannot read its columns.
 */
final class HiddenTableSqlite extends Sqlite
{
    public function tableExists(string $tableName, ?string $schemaName = null): bool
    {
        return 'customers' !== $tableName && parent::tableExists($tableName, $schemaName);
    }
}
