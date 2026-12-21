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

use Crest\Generator\Model\Exceptions\TablesGiveOneClass;
use Crest\Generator\Model\ModelNames;
use Crest\Project\Exceptions\TableGivesNoClass;
use PHPUnit\Framework\TestCase;

/**
 * The class of a table (#53): the line of models.classes, else the class of
 * the table, and the clash of two tables that give one class (#86).
 */
final class TableClassesTest extends TestCase
{
    public function testALineOfClassesEndsTheClash(): void
    {
        $names = ModelNames::of(['classes' => ['audit.users' => 'AuditUser']])
            ->withTables(['users', 'audit.users']);

        $this->assertSame('AuditUser', $names->tableClasses->classOf('audit.users'));
        $this->assertSame('Users', $names->tableClasses->classOf('users'));

        // The line takes audit.users out of the group of Users.
        $this->assertSame(
            'Users',
            ModelNames::of(['classes' => ['audit.users' => 'AuditUser']])
                ->withTables(['audit.users', 'billing.users'])
                ->tableClasses->classOf('billing.users')
        );
    }

    public function testAMapKeyThatIsANumberStaysAKey(): void
    {
        // PHP makes the key 2024 an integer.
        $names = ModelNames::of(['schema' => 'public', 'classes' => ['2024' => 'Year']]);

        $this->assertSame('Year', $names->tableClasses->classOf('2024'));
    }

    public function testAMapKeyWithTheDefaultSchemaIsTheTable(): void
    {
        $names = ModelNames::of(['schema' => ['public', 'billing'], 'classes' => ['public.users' => 'Person']]);

        $this->assertSame('Person', $names->tableClasses->classOf('users'));
        $this->assertSame(['users'], $names->tableClasses->mapped());
    }

    public function testAMapKeyWithTheStartOfTheDefaultSchemaKeepsItsSchema(): void
    {
        // publicity is not public.
        $names = ModelNames::of(
            ['schema' => ['public', 'publicity'], 'classes' => ['publicity.users' => 'PublicityUser']]
        );

        $this->assertSame(['publicity.users'], $names->tableClasses->mapped());
        $this->assertSame('PublicityUser', $names->tableClasses->classOf('publicity.users'));
    }

    public function testAMapLineGivesAClassToANameWithNoClass(): void
    {
        $names = ModelNames::of(['classes' => ['user-profiles' => 'UserProfile', 'list' => 'Listing']]);

        $this->assertSame('UserProfile', $names->tableClasses->classOf('user-profiles'));
        $this->assertSame('Listing', $names->tableClasses->classOf('list'));
    }

    public function testAMapLineWins(): void
    {
        $names = ModelNames::of(['classes' => ['users' => 'Member']]);

        $this->assertSame('Member', $names->tableClasses->classOf('users'));
        $this->assertSame('Orders', $names->tableClasses->classOf('orders'));
    }

    public function testANameInAnotherCaseIsTheListedTable(): void
    {
        // MySQL with lower_case_table_names lists billing.payments, and
        // finds the table for billing.Payments. With 2, it lists the name in
        // the case of its CREATE TABLE.
        $names = ModelNames::of(['schema' => ['public', 'billing']]);

        $this->assertSame(
            'Payments',
            $names->withTables(['billing.payments'])->tableClasses->classOf('billing.Payments')
        );
        $this->assertSame(
            'Payments',
            $names->withTables(['billing.Payments'])->tableClasses->classOf('billing.payments')
        );
    }

    public function testANameInAnotherCaseNamesTheListedTable(): void
    {
        // The line of models.classes must have the listed name, which --all
        // uses.
        $names = ModelNames::of(['schema' => ['public', 'billing']])->withTables(['payments', 'billing.payments']);

        $this->expectException(TablesGiveOneClass::class);
        $this->expectExceptionMessage(
            "the tables billing.payments and payments give the class Payments; "
            . "add 'billing.payments' to models.classes"
        );

        $names->tableClasses->classOf('billing.Payments');
    }

    public function testANameWithNoClassDoesNotEndTheTables(): void
    {
        $names = ModelNames::of([])->withTables(['user-profiles', 'users', 'audit.users']);

        $this->expectException(TablesGiveOneClass::class);
        $this->expectExceptionMessage('the tables audit.users and users give the class Users');

        $names->tableClasses->classOf('audit.users');
    }

    public function testATableOfAnotherSchemaGetsTheClassOfItsTable(): void
    {
        $names = ModelNames::of(['schema' => ['public', 'billing']])->withTables(['invoices', 'billing.invoice_lines']);

        $this->assertSame('InvoiceLines', $names->tableClasses->classOf('billing.invoice_lines'));
        $this->assertSame('Invoices', ModelNames::of([])->tableClasses->classOf('billing.invoices'));
    }

    public function testATableWithALineKeepsTheClass(): void
    {
        // audit.users has its line, so only billing.users needs one.
        $names = ModelNames::of(['classes' => ['audit.users' => 'Users']])
            ->withTables(['audit.users', 'billing.users']);

        $this->expectException(TablesGiveOneClass::class);
        $this->expectExceptionMessage(
            "the tables audit.users and billing.users give the class Users; add 'billing.users' to models.classes"
        );

        $names->tableClasses->classOf('billing.users');
    }

    public function testATableWithNoClassStillStops(): void
    {
        $this->expectException(TableGivesNoClass::class);
        $this->expectExceptionMessage("'user-profiles' gives no usable class name");

        ModelNames::of([])->tableClasses->classOf('user-profiles');
    }

    public function testMappedGivesTheTablesOfTheMap(): void
    {
        // PHP makes the key 9 an integer; mapped() gives a string.
        $this->assertSame(
            ['users', '9'],
            ModelNames::of(['classes' => ['users' => 'Member', '9' => 'Nine']])->tableClasses->mapped()
        );
    }

    public function testTheDefaultTableKeepsAClassThatAnotherSchemaHas(): void
    {
        $names = ModelNames::of(['schema' => ['public', 'audit']])->withTables(['users', 'audit.users']);

        $this->assertSame('Users', $names->tableClasses->classOf('users'));

        $this->expectException(TablesGiveOneClass::class);
        $this->expectExceptionMessage(
            "the tables audit.users and users give the class Users; add 'audit.users' to models.classes"
        );

        $names->tableClasses->classOf('audit.users');
    }

    public function testTheDefaultTableNamesOnlyTheTableOfTheCall(): void
    {
        // Each table of another schema needs its own line, so the message
        // names only the table of the call.
        $names = ModelNames::of([])->withTables(['users', 'audit.users', 'billing.Users']);

        $this->expectException(TablesGiveOneClass::class);
        $this->expectExceptionMessage(
            "the tables audit.users, billing.Users and users give the class Users; "
            . "add 'billing.Users' to models.classes"
        );

        $names->tableClasses->classOf('billing.Users');
    }

    public function testTwoListedNamesThatDifferOnlyInCaseStop(): void
    {
        // PostgreSQL keeps the case of a quoted name: these are two tables,
        // and PHP sees one class.
        $names = ModelNames::of(['schema' => ['public', 'billing']])
            ->withTables(['billing.Payments', 'billing.payments']);

        $this->expectException(TablesGiveOneClass::class);
        $this->expectExceptionMessage(
            "the tables billing.Payments and billing.payments give the class Payments; "
            . "add 'billing.Payments' or 'billing.payments' to models.classes"
        );

        $names->tableClasses->classOf('billing.Payments');
    }

    public function testTwoOtherSchemasWithOneNameNameBothKeys(): void
    {
        $names = ModelNames::of([])->withTables(['audit.users', 'billing.users']);

        $this->expectException(TablesGiveOneClass::class);
        $this->expectExceptionMessage(
            "the tables audit.users and billing.users give the class Users; "
            . "add 'audit.users' or 'billing.users' to models.classes"
        );

        $names->tableClasses->classOf('audit.users');
    }
}
