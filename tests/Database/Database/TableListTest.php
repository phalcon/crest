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

namespace Crest\Tests\Database\Database;

use Crest\Database\TableList;
use Crest\Generator\Model\ModelNames;
use Crest\Tests\Database\AbstractDatabaseTestCase;
use Crest\Tests\Support\Migrations\CustomerNamesViewMigration;
use Crest\Tests\Support\Migrations\CustomersMigration;

/**
 * The tables of the database on each driver. MySQL and PostgreSQL give the
 * views in listTables(), and TableList removes them.
 *
 * @group mysql
 * @group pgsql
 * @group sqlite
 */
final class TableListTest extends AbstractDatabaseTestCase
{
    public function testTablesHasNoViewsAndNoInternalTables(): void
    {
        // On SQLite, the table of CustomersMigration makes sqlite_sequence.
        $this->createTables(CustomersMigration::class, CustomerNamesViewMigration::class);

        $this->assertSame(['customers'], TableList::tables($this->adapter(), ModelNames::of([])->schemaNames));
    }
}
