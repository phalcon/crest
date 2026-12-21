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

namespace Crest\Tests\Unit\Generator\Model;

use Crest\Generator\Model\Exceptions\ModelsSchemaOnSqlite;
use Crest\Generator\Model\Exceptions\SchemaNotInModels;
use Crest\Generator\Model\ModelNames;
use Phalcon\Db\Adapter\AdapterInterface;
use PHPUnit\Framework\TestCase;

/**
 * The schemas of models.schema (#69, #86), and the names of the tables of each schema.
 */
final class SchemaNamesTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, mixed>, string, string}>
     */
    public static function namesOfOtherSchemas(): iterable
    {
        yield 'a list' => [
            ['schema' => ['public', 'billing']],
            'crm.customers',
            "the schema 'crm' of 'crm.customers' is not in models.schema",
        ];
        yield 'a string' => [
            ['schema' => 'billing'],
            'crm.customers',
            "the schema 'crm' of 'crm.customers' is not in models.schema",
        ];
        yield 'no key' => [[], 'crm.customers', "the schema 'crm' of 'crm.customers' is not in models.schema"];
        // The compare keeps the case: PostgreSQL keeps it.
        yield 'another case' => [
            ['schema' => ['public', 'billing']],
            'Billing.invoices',
            "the schema 'Billing' of 'Billing.invoices' is not in models.schema",
        ];
    }

    public function testANullSchemaIsNoSchema(): void
    {
        $names = ModelNames::of(['schema' => null]);

        $this->assertNull($names->schemaNames->schema());
        $this->assertNull($names->schemaNames->schemaOf('invoices'));
    }

    public function testASchemaListGivesEachSchema(): void
    {
        $names = ModelNames::of(['schema' => ['public', 'billing']]);

        $this->assertSame(['public', 'billing'], $names->schemaNames->schemas());
        $this->assertSame('public', $names->schemaNames->schema());
        $this->assertTrue($names->schemaNames->isList());
    }

    public function testAStringIsAListOfOne(): void
    {
        $names = ModelNames::of(['schema' => 'billing']);

        $this->assertSame(['billing'], $names->schemaNames->schemas());
        $this->assertFalse($names->schemaNames->isList());
        $this->assertFalse(ModelNames::of(['schema' => ['billing']])->schemaNames->isList());
    }

    public function testCheckSchemaPassesOnAServer(): void
    {
        $names = ModelNames::of(['schema' => 'billing']);

        $names->schemaNames->checkSchema($this->adapter('mysql'));
        $this->addToAssertionCount(1);

        $names->schemaNames->checkSchema($this->adapter('pgsql'));
        $this->addToAssertionCount(1);
    }

    public function testCheckSchemaPassesOnSqliteWithNoSchema(): void
    {
        ModelNames::of([])->schemaNames->checkSchema($this->adapter('sqlite'));
        $this->addToAssertionCount(1);
    }

    public function testCheckSchemaStopsOnSqlite(): void
    {
        $this->expectException(ModelsSchemaOnSqlite::class);
        $this->expectExceptionMessage(
            "crest.php: models.schema is 'billing', but SQLite has no schemas; remove the key"
        );

        ModelNames::of(['schema' => 'billing'])->schemaNames->checkSchema($this->adapter('sqlite'));
    }

    public function testCheckSchemaStopsOnSqliteWithAList(): void
    {
        $this->expectException(ModelsSchemaOnSqlite::class);
        $this->expectExceptionMessage(
            "crest.php: models.schema is 'public, billing', but SQLite has no schemas; remove the key"
        );

        ModelNames::of(['schema' => ['public', 'billing']])->schemaNames->checkSchema($this->adapter('sqlite'));
    }

    public function testNameIsBareForTheDefaultSchema(): void
    {
        $names = ModelNames::of(['schema' => ['public', 'billing']]);

        $this->assertSame('users', $names->schemaNames->name('public', 'users'));
        $this->assertSame('billing.users', $names->schemaNames->name('billing', 'users'));
        $this->assertSame('users', ModelNames::of([])->schemaNames->name(null, 'users'));
        $this->assertSame('users', ModelNames::of(['schema' => 'billing'])->schemaNames->name('billing', 'users'));
    }

    public function testNameOfGivesTheTableForTheDefaultSchema(): void
    {
        // A name with no schema is a table of the default schema (#86), so
        // the two names are one name.
        $names = ModelNames::of(['schema' => ['public', 'billing']]);

        $this->assertSame('billing.invoices', $names->schemaNames->nameOf('billing.invoices'));
        $this->assertSame('invoices', $names->schemaNames->nameOf('public.invoices'));
        $this->assertSame('invoices', $names->schemaNames->nameOf('invoices'));
        $this->assertSame(
            'vendors',
            ModelNames::of(['schema' => 'crest_billing'])->schemaNames->nameOf('crest_billing.vendors')
        );
    }

    /**
     * @param array<string, mixed> $models
     *
     * @dataProvider namesOfOtherSchemas
     */
    public function testNameOfStopsForASchemaNotInTheList(array $models, string $name, string $message): void
    {
        $this->expectException(SchemaNotInModels::class);
        $this->expectExceptionMessage($message);

        ModelNames::of($models)->schemaNames->nameOf($name);
    }

    public function testNoSchemaKeyHasNoSchemas(): void
    {
        $this->assertSame([], ModelNames::of([])->schemaNames->schemas());
        $this->assertFalse(ModelNames::of([])->schemaNames->isList());
    }

    public function testNoSchemaKeyIsNoSchema(): void
    {
        $names = ModelNames::of([]);

        $this->assertNull($names->schemaNames->schema());
        $this->assertNull($names->schemaNames->schemaOf('invoices'));
    }

    public function testSchemaOfAndTableOfSplitAName(): void
    {
        $names = ModelNames::of(['schema' => ['public', 'billing']]);

        $this->assertSame('billing', $names->schemaNames->schemaOf('billing.invoices'));
        $this->assertSame('invoices', $names->schemaNames->tableOf('billing.invoices'));
        $this->assertSame('public', $names->schemaNames->schemaOf('invoices'));
        $this->assertSame('invoices', $names->schemaNames->tableOf('invoices'));
        // Only the first dot splits the name.
        $this->assertSame('billing', $names->schemaNames->schemaOf('billing.a.b'));
        $this->assertSame('a.b', $names->schemaNames->tableOf('billing.a.b'));
    }

    public function testTheSchemaIsTheSchemaOfEachTable(): void
    {
        $names = ModelNames::of(['schema' => 'billing']);

        $this->assertSame('billing', $names->schemaNames->schema());
        $this->assertSame('billing', $names->schemaNames->schemaOf('invoices'));
        $this->assertSame('billing', $names->schemaNames->schemaOf('users'));
    }

    /**
     * An adapter that gives only its type.
     */
    private function adapter(string $type): AdapterInterface
    {
        return $this->createConfiguredStub(AdapterInterface::class, ['getType' => $type]);
    }
}
