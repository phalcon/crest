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

namespace Crest\Tests\Unit\Generator;

use Crest\Generator\TableNames;
use Phalcon\DataMapper\Pdo\Connection;
use PHPUnit\Framework\TestCase;

/**
 * The names of the tables through a DataMapper connection, on SQLite in
 * memory. The database suites run the queries of MySQL, MariaDB and
 * PostgreSQL.
 */
final class TableNamesTest extends TestCase
{
    /**
     * The driver, and a part of the query that reads its catalog.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function servers(): iterable
    {
        yield 'mysql and mariadb' => ['mysql', "TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'"];
        yield 'pgsql' => ['pgsql', "table_schema = current_schema() AND table_type = 'BASE TABLE'"];
    }

    /**
     * @dataProvider servers
     */
    public function testAServerIsReadThroughItsCatalog(string $driver, string $catalog): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('getDriverName')->willReturn($driver);
        $connection->expects($this->once())
            ->method('fetchColumn')
            ->with($this->stringContains($catalog))
            ->willReturn(['users']);

        $this->assertSame(['users'], TableNames::of($connection));
    }

    public function testSqliteGivesNoViewAndNoInternalTable(): void
    {
        // AUTOINCREMENT makes SQLite create sqlite_sequence.
        $connection = new Connection('sqlite::memory:');
        $connection->exec('CREATE TABLE notes (body TEXT)');
        $connection->exec('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT)');
        $connection->exec('CREATE VIEW names AS SELECT name FROM users');

        $this->assertSame(['notes', 'users'], TableNames::of($connection));
    }

    public function testSqliteKeepsATableWithAnUnderscoreLikeTheInternalPrefix(): void
    {
        // In LIKE, _ is any character: the query escapes it, so sqliteXdata
        // is a usual table.
        $connection = new Connection('sqlite::memory:');
        $connection->exec('CREATE TABLE sqliteXdata (body TEXT)');

        $this->assertSame(['sqliteXdata'], TableNames::of($connection));
    }
}
