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

use Crest\Contracts\Database\Exceptions\DatabaseThrowable;
use Crest\Database\ColumnTypes;
use Crest\Database\Exceptions\TableNotFound;
use Crest\Generator\Model\ModelNames;
use Phalcon\Db\Adapter\AdapterInterface;
use Phalcon\Db\Column;
use PHPUnit\Framework\TestCase;

/**
 * The type map of make:model. SQLite cannot give TYPE_DOUBLE, TYPE_BOOLEAN or
 * the small integer types through describeColumns(), so this test holds those
 * rows of the map.
 *
 * The reads of a table of a schema (#69) use a stub adapter, so the unit
 * suite holds them too.
 */
final class ColumnTypesTest extends TestCase
{
    /**
     * The Phalcon column type, and the PHP type that it gives.
     *
     * @return iterable<string, array{int|string, string}>
     */
    public static function types(): iterable
    {
        yield 'integer' => [Column::TYPE_INTEGER, 'int'];
        yield 'big integer' => [Column::TYPE_BIGINTEGER, 'int'];
        yield 'small integer' => [Column::TYPE_SMALLINTEGER, 'int'];
        yield 'medium integer' => [Column::TYPE_MEDIUMINTEGER, 'int'];
        yield 'tiny integer' => [Column::TYPE_TINYINTEGER, 'int'];
        yield 'float' => [Column::TYPE_FLOAT, 'float'];
        yield 'double' => [Column::TYPE_DOUBLE, 'float'];
        yield 'boolean' => [Column::TYPE_BOOLEAN, 'bool'];
        yield 'varchar' => [Column::TYPE_VARCHAR, 'string'];
        yield 'decimal keeps its precision' => [Column::TYPE_DECIMAL, 'string'];
        yield 'json' => [Column::TYPE_JSON, 'string'];
        yield 'a type given as a string' => ['custom', 'string'];
    }

    public function testAMissingTableNamesTheOtherSchemasThatHaveIt(): void
    {
        // audit has a view, crm a table, billing neither.
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('tableExists')->willReturnCallback(
            static fn (string $table, ?string $schema = null): bool => 'invoices' === $table && 'crm' === $schema
        );
        $adapter->method('viewExists')->willReturnCallback(
            static fn (string $view, ?string $schema = null): bool => 'invoices' === $view && 'audit' === $schema
        );

        $this->assertSame(
            "table 'invoices' was not found in the schema 'public' of the 'db' service; "
            . 'did you mean audit.invoices, crm.invoices?',
            $this->error($adapter, ['public', 'billing', 'audit', 'crm'], 'invoices')
        );
    }

    public function testAMissingTableWithNoOtherSchemaHasNoHint(): void
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('tableExists')->willReturn(false);
        $adapter->method('viewExists')->willReturn(false);

        $this->assertSame(
            "table 'invoices' was not found in the schema 'public' of the 'db' service",
            $this->error($adapter, ['public', 'billing'], 'invoices')
        );
    }

    public function testANameWithASchemaGetsNoHint(): void
    {
        // The name gives the schema, so crest does not look in the others.
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('tableExists')->willReturnCallback(
            static fn (string $table, ?string $schema = null): bool => 'public' === $schema
        );
        $adapter->method('viewExists')->willReturn(false);

        $this->assertSame(
            "table 'invoices' was not found in the schema 'billing' of the 'db' service",
            $this->error($adapter, ['public', 'billing'], 'billing.invoices')
        );
    }

    public function testATableThatIsNotFoundWithNoSchemaNamesTheDatabase(): void
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('tableExists')->willReturn(false);

        $this->expectException(TableNotFound::class);
        $this->expectExceptionMessage("table 'users' was not found in the database of the 'db' service");

        ColumnTypes::of($adapter, 'users');
    }

    public function testATableThatIsNotInTheSchemaNamesTheSchema(): void
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('tableExists')->willReturn(false);

        $this->expectException(TableNotFound::class);
        $this->expectExceptionMessage("table 'users' was not found in the schema 'billing' of the 'db' service");

        ColumnTypes::of($adapter, 'users', 'billing');
    }

    public function testAViewIsReadAsATable(): void
    {
        // SQLite: tableExists() does not find a view (cphalcon #17768), so
        // crest also asks viewExists() (#88). The schema goes to both.
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('tableExists')->willReturn(false);
        $adapter->method('viewExists')->willReturnCallback(
            static fn (string $view, ?string $schema = null): bool => 'customer_names' === $view
                && 'billing' === $schema
        );
        $adapter->method('describeColumns')->willReturn([new Column('name', ['type' => Column::TYPE_VARCHAR])]);

        $this->assertSame(['name' => 'string'], ColumnTypes::of($adapter, 'customer_names', 'billing'));
    }

    public function testOfNameReadsATableOfAnotherSchema(): void
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('tableExists')->willReturnCallback(
            static fn (string $table, ?string $schema = null): bool => 'invoices' === $table && 'billing' === $schema
        );
        $adapter->method('describeColumns')->willReturn([new Column('total', ['type' => Column::TYPE_DECIMAL])]);

        $this->assertSame(
            ['total' => 'string'],
            ColumnTypes::ofName(
                $adapter,
                ModelNames::of(['schema' => ['public', 'billing']])->schemaNames,
                'billing.invoices'
            )
        );
    }

    public function testOfReadsTheTableOfTheSchema(): void
    {
        $adapter = $this->createStub(AdapterInterface::class);
        $adapter->method('tableExists')->willReturnCallback(
            static fn (string $table, ?string $schema = null): bool => 'billing' === $schema
        );
        $adapter->method('describeColumns')->willReturnCallback(
            static fn (string $table, ?string $schema = null): array => 'billing' === $schema
                ? [new Column('email', ['type' => Column::TYPE_VARCHAR])]
                : [new Column('name', ['type' => Column::TYPE_VARCHAR])]
        );

        $this->assertSame(['email' => 'string'], ColumnTypes::of($adapter, 'users', 'billing'));
    }

    /**
     * @dataProvider types
     */
    public function testTypeMapsAColumnTypeToAPhpType(int | string $type, string $expected): void
    {
        $this->assertSame($expected, ColumnTypes::type($type));
    }

    /**
     * The message of the error of ofName().
     *
     * @param list<string> $schemas
     */
    private function error(AdapterInterface $adapter, array $schemas, string $name): string
    {
        try {
            ColumnTypes::ofName($adapter, ModelNames::of(['schema' => $schemas])->schemaNames, $name);
        } catch (DatabaseThrowable $exception) {
            return $exception->getMessage();
        }

        $this->fail('ofName() did not stop.');
    }
}
