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

namespace Crest\Tests\Unit\Database;

use Crest\Database\Exceptions\SchemaNotRead;
use Crest\Database\TableList;
use Crest\Generator\Model\ModelNames;
use PDOException;
use Phalcon\Db\Adapter\AdapterInterface;
use PHPUnit\Framework\TestCase;

/**
 * The reads of the tables and the views of each schema, with a stub adapter.
 */
final class TableListTest extends TestCase
{
    /**
     * The error of MySQL for a schema that does not exist.
     */
    private const UNKNOWN = "SQLSTATE[42000]: Syntax error or access violation: 1049 Unknown database 'billing'";

    public function testAReadErrorWithNoSchemaIsNotChanged(): void
    {
        $this->expectException(PDOException::class);
        $this->expectExceptionMessage(self::UNKNOWN);

        TableList::listed($this->failingAdapter(new PDOException(self::UNKNOWN)), ModelNames::of([])->schemaNames);
    }

    public function testASchemaOfTheListThatCannotBeReadStops(): void
    {
        $previous = new PDOException(self::UNKNOWN);
        $adapter  = $this->createStub(AdapterInterface::class);
        $adapter->method('getType')->willReturn('mysql');
        $adapter->method('listTables')->willReturnCallback(
            static fn (?string $schema = null): array => 'billing' === $schema ? throw $previous : ['users']
        );

        try {
            TableList::listed($adapter, ModelNames::of(['schema' => ['crest', 'billing']])->schemaNames);
        } catch (SchemaNotRead $exception) {
            $this->assertSame("the schema 'billing' cannot be read: " . self::UNKNOWN, $exception->getMessage());
            $this->assertSame($previous, $exception->getPrevious());

            return;
        }

        $this->fail('The schema read did not stop.');
    }

    public function testASchemaThatCannotBeReadStops(): void
    {
        $previous = new PDOException(self::UNKNOWN);

        try {
            TableList::listed($this->failingAdapter($previous), ModelNames::of(['schema' => 'billing'])->schemaNames);
        } catch (SchemaNotRead $exception) {
            $this->assertSame("the schema 'billing' cannot be read: " . self::UNKNOWN, $exception->getMessage());
            $this->assertSame($previous, $exception->getPrevious());

            return;
        }

        $this->fail('The schema read did not stop.');
    }

    public function testListedGivesTheNamesOfEachSchema(): void
    {
        $this->assertSame(
            [['users', 'billing.invoices', 'billing.totals'], ['billing.totals']],
            TableList::listed(
                $this->schemaAdapter(
                    ['public' => ['users'], 'billing' => ['invoices', 'totals']],
                    ['billing' => ['totals']]
                ),
                ModelNames::of(['schema' => ['public', 'billing']])->schemaNames
            )
        );
    }

    /**
     * An adapter of MySQL whose list of the tables throws the exception.
     */
    private function failingAdapter(PDOException $exception): AdapterInterface
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('getType')->willReturn('mysql');
        $adapter->method('listTables')->willThrowException($exception);

        return $adapter;
    }

    /**
     * An adapter of PostgreSQL that gives the tables and the views of each
     * schema.
     *
     * @param array<string, list<string>> $tables
     * @param array<string, list<string>> $views
     */
    private function schemaAdapter(array $tables, array $views = []): AdapterInterface
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('getType')->willReturn('pgsql');
        $adapter->method('listTables')->willReturnCallback(
            static fn (?string $schema = null): array => $tables[(string) $schema] ?? []
        );
        $adapter->method('listViews')->willReturnCallback(
            static fn (?string $schema = null): array => $views[(string) $schema] ?? []
        );

        return $adapter;
    }
}
