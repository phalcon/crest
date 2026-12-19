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

namespace Crest\Tests\Database\Generator;

use Crest\Generator\TableNames;
use Crest\Tests\Database\AbstractDatabaseTestCase;
use Crest\Tests\Support\Migrations\CustomerNamesViewMigration;
use Crest\Tests\Support\Migrations\CustomersMigration;
use Crest\Tests\Support\Migrations\UsersMigration;
use Crest\Tests\Support\TestDatabase;

use function sort;

/**
 * The tables of the database for the questions of guide, through the
 * DataMapper connection of an ADR project, on each driver. A view is not a
 * table.
 *
 * @group mysql
 * @group pgsql
 * @group sqlite
 */
final class TableNamesTest extends AbstractDatabaseTestCase
{
    public function testTheTablesHaveNoView(): void
    {
        $this->createTables(UsersMigration::class, CustomersMigration::class, CustomerNamesViewMigration::class);

        $tables = TableNames::of(TestDatabase::connection());

        sort($tables);

        $this->assertSame(['customers', 'users'], $tables);
    }
}
