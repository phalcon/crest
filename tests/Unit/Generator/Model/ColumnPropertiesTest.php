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

use Crest\Generator\Model\Exceptions\ColumnsShareMethods;
use Crest\Generator\Model\Exceptions\Exception;
use Crest\Generator\Model\Exceptions\NoUsableProperty;
use Crest\Generator\Model\Exceptions\PropertyColumnNotFound;
use Crest\Generator\Model\ModelNames;
use PHPUnit\Framework\TestCase;

/**
 * The property of a column (#53, spec 3.2): --property, the PropertyName
 * attribute, the camelCase rule, and the checks of the final names (#70).
 */
final class ColumnPropertiesTest extends TestCase
{
    /**
     * @return iterable<string, array{ModelNames, list<string>, string}>
     */
    public static function badNames(): iterable
    {
        $model = 'has the name of a property of Phalcon\\Mvc\\Model';

        yield 'a column that is not a name' => [
            ModelNames::of([]),
            ['id', 'first name'],
            "column 'first name' of table 't' is not a usable property name; "
            . 'give it one with --property="first name=<name>"',
        ];
        yield 'a column with the name of a model property' => [
            ModelNames::of([]),
            ['container'],
            "column 'container' of table 't' " . $model . '; give it another name with --property="container=<name>"',
        ];
        yield 'a camelCase name that is not a name' => [
            ModelNames::of(['camelCase' => true]),
            ['_1x'],
            "column '_1x' of table 't' gives '1x' with camelCase, which is not a usable property name; "
            . 'give it one with --property="_1x=<name>"',
        ];
        yield 'a camelCase name of a model property' => [
            ModelNames::of(['camelCase' => true]),
            ['container_'],
            "column 'container_' of table 't' gives 'container' with camelCase, which " . $model
            . '; give it another name with --property="container_=<name>"',
        ];
        yield 'a given name that is not a name' => [
            ModelNames::of([])->withGiven('t', ['id' => 'first-name']),
            ['id'],
            "--property: 'id' gives 'first-name', which is not a usable property name",
        ];
        yield 'a given name of a model property' => [
            ModelNames::of([])->withGiven('t', ['box' => 'container']),
            ['box'],
            "--property: 'box' gives 'container', which " . $model,
        ];
        yield 'a stored name that is not a name' => [
            ModelNames::of([])->withStored('t', ['id' => ['name' => 'first-name', 'line' => 9]], '/b.php'),
            ['id'],
            "/b.php, line 9: the property name 'first-name' is not usable; change it",
        ];
        yield 'a stored name of a model property' => [
            ModelNames::of([])->withStored('t', ['id' => ['name' => 'container', 'line' => 9]], '/b.php'),
            ['id'],
            "/b.php, line 9: the property name 'container' " . $model . '; change it',
        ];
        yield 'two columns, one name' => [
            ModelNames::of(['camelCase' => true]),
            ['first_name', 'firstName'],
            "columns 'first_name' and 'firstName' of table 't' give the same property firstName; "
            . 'give one of them another name with --property',
        ];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function camelCaseNames(): iterable
    {
        yield 'snake case' => ['first_name', 'firstName'];
        yield 'camel case' => ['firstName', 'firstName'];
        yield 'one word' => ['name', 'name'];
        yield 'capitals' => ['ID', 'iD'];
        yield 'capitals with an underscore' => ['USER_ID', 'uSERID'];
        yield 'two underscores' => ['a__b', 'aB'];
        yield 'a first underscore' => ['_id', 'id'];
    }

    /**
     * Conflict a of #70 (spec 3.4): a getter or a setter that Phalcon\Mvc\Model
     * has, for each source of the name.
     *
     * @return iterable<string, array{ModelNames, list<string>, string}>
     */
    public static function modelMethods(): iterable
    {
        $model  = 'which Phalcon\\Mvc\\Model has';
        $getSet = ModelNames::of(['getSet' => true]);

        yield 'the column' => [
            $getSet,
            ['id', 'source'],
            "column 'source' of table 'pages' gives the method getSource(), " . $model
            . '; give it another name with --property="source=<name>"',
        ];
        yield 'the column with camelCase' => [
            ModelNames::of(['camelCase' => true, 'getSet' => true]),
            ['write_connection'],
            "column 'write_connection' of table 'pages' gives the method getWriteConnection(), " . $model
            . '; give it another name with --property="write_connection=<name>"',
        ];
        yield 'a setter only' => [
            $getSet,
            ['connection_service'],
            "column 'connection_service' of table 'pages' gives the method setConnectionService(), " . $model
            . '; give it another name with --property="connection_service=<name>"',
        ];
        yield 'the property option' => [
            $getSet->withGiven('pages', ['title' => 'source']),
            ['title'],
            "--property: 'source' gives the method getSource(), " . $model,
        ];
        yield 'an attribute' => [
            $getSet->withStored('pages', ['title' => ['name' => 'messages', 'line' => 7]], '/b.php'),
            ['title'],
            "/b.php, line 7: the property name 'messages' gives the method getMessages(), " . $model . '; change it',
        ];
    }

    /**
     * Conflict b of #70 (spec 3.4), for each source of the name. PHP method
     * names are not case-sensitive.
     *
     * @return iterable<string, array{ModelNames, list<string>, string}>
     */
    public static function twoPropertiesOneMethod(): iterable
    {
        $message = "columns 'first_name' and '%s' of table 'people' give the same methods getFirstName() "
            . 'and setFirstName(); give one of them another name with --property';
        $getSet  = ModelNames::of(['getSet' => true]);

        yield 'the same name' => [$getSet, ['first_name', 'firstName'], sprintf($message, 'firstName')];
        yield 'case only' => [$getSet, ['first_name', 'firstname'], sprintf($message, 'firstname')];
        yield 'the property option' => [
            $getSet->withGiven('people', ['fname' => 'firstName']),
            ['first_name', 'fname'],
            sprintf($message, 'fname'),
        ];
        yield 'an attribute' => [
            $getSet->withStored('people', ['fname' => ['name' => 'firstName', 'line' => 7]], '/b.php'),
            ['first_name', 'fname'],
            sprintf($message, 'fname'),
        ];
    }

    /**
     * @param list<string> $columns
     *
     * @dataProvider badNames
     */
    public function testABadNameStopsWithItsSource(ModelNames $names, array $columns, string $message): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage($message);

        $names->columnProperties->properties('t', $columns);
    }

    public function testAFailedTableStopsWithItsReason(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('the reason');

        ModelNames::of([])
            ->withFailed('customers', new Exception('the reason'))
            ->columnProperties
            ->propertyOf('customers', 'id');
    }

    public function testAGivenColumnThatTheTableDoesNotHaveStops(): void
    {
        $this->expectException(PropertyColumnNotFound::class);
        $this->expectExceptionMessage("--property: table 'users' has no column 'Name'; did you mean name?");

        ModelNames::of([])
            ->withGiven('users', ['Name' => 'fullName'])
            ->columnProperties
            ->properties('users', ['id', 'name']);
    }

    public function testAGivenColumnWithNoMatchHasNoHint(): void
    {
        $this->expectException(PropertyColumnNotFound::class);
        $this->expectExceptionMessageMatches("/\\A--property: table 'users' has no column 'nope'\\z/");

        ModelNames::of([])->withGiven('users', ['nope' => 'x'])->columnProperties->properties('users', ['id', 'name']);
    }

    public function testAGivenNameAppliesOnlyToItsTable(): void
    {
        $names = ModelNames::of([])->withGiven('users', ['id' => 'code']);

        $this->assertSame('code', $names->columnProperties->propertyOf('users', 'id'));
        $this->assertSame('id', $names->columnProperties->propertyOf('orders', 'id'));
    }

    public function testAHintGivesTheColumnWithItsCase(): void
    {
        $this->expectException(PropertyColumnNotFound::class);
        $this->expectExceptionMessage("--property: table 'users' has no column 'firstname'; did you mean FirstName?");

        ModelNames::of([])
            ->withGiven('users', ['firstname' => 'x'])
            ->columnProperties
            ->properties('users', ['id', 'FirstName']);
    }

    /**
     * @param list<string> $columns
     *
     * @dataProvider modelMethods
     */
    public function testAMethodOfTheModelStops(ModelNames $names, array $columns, string $message): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage($message);

        $names->columnProperties->properties('pages', $columns);
    }

    public function testANumericColumnCanGetAName(): void
    {
        // PHP makes the key 2024 an integer.
        $this->assertSame(
            ['id' => 'id', '2024' => 'year'],
            ModelNames::of([])->withGiven('t', ['2024' => 'year'])->columnProperties->properties('t', ['id', '2024'])
        );
    }

    public function testAttributesGivesTheGivenAndTheStoredNames(): void
    {
        // In the order of the columns. A stored name of a column that is gone
        // is not in the next base.
        $names = ModelNames::of([])
            ->withStored(
                't',
                [
                    'a'    => ['name' => 'x', 'line' => 6],
                    'gone' => ['name' => 'g', 'line' => 7],
                    'b'    => ['name' => 'y', 'line' => 8],
                ],
                '/b.php'
            )
            ->withGiven('t', ['b' => 'z', 'c' => 'w']);

        $this->assertSame(
            ['c' => 'w', 'b' => 'z', 'a' => 'x'],
            $names->columnProperties->attributes('t', ['c', 'b', 'a'])
        );
        $this->assertSame([], $names->columnProperties->attributes('other', ['a']));
    }

    /**
     * @dataProvider camelCaseNames
     */
    public function testCamelCaseGivesTheName(string $column, string $expected): void
    {
        $this->assertSame($expected, ModelNames::of(['camelCase' => true])->columnProperties->propertyOf('t', $column));
    }

    public function testCamelCaseIsOffByDefault(): void
    {
        $this->assertSame('first_name', ModelNames::of([])->columnProperties->propertyOf('t', 'first_name'));
        $this->assertSame(
            'first_name',
            ModelNames::of(['camelCase' => false])->columnProperties->propertyOf('t', 'first_name')
        );
    }

    public function testDroppedGivesALineForEachColumnThatIsGone(): void
    {
        $names = ModelNames::of([])->withStored(
            't',
            [
                'zed'  => ['name' => 'z', 'line' => 6],
                'a'    => ['name' => 'x', 'line' => 7],
                'gone' => ['name' => 'g', 'line' => 8],
            ],
            '/b.php'
        );

        $this->assertSame(
            [
                "Dropped the property name g of column 'gone': the table has no such column",
                "Dropped the property name z of column 'zed': the table has no such column",
            ],
            $names->columnProperties->dropped('t', ['a'])
        );
        $this->assertSame([], $names->columnProperties->dropped('other', ['a']));
    }

    public function testFieldOfGivesTheName(): void
    {
        $this->assertSame(
            'customerId',
            ModelNames::of(['camelCase' => true])->columnProperties->fieldOf('invoices', 'customer_id')
        );
    }

    public function testFieldOfStopsOnANameThatIsNotUsable(): void
    {
        $this->expectException(NoUsableProperty::class);
        $this->expectExceptionMessage("column 'id' of table 'customers' has no usable property name");

        ModelNames::of([])
            ->withStored('customers', ['id' => ['name' => '2nd', 'line' => 6]], '/b.php')
            ->columnProperties->fieldOf('customers', 'id');
    }

    public function testFieldOfStopsOnTheNameOfAModelProperty(): void
    {
        $this->expectException(NoUsableProperty::class);
        $this->expectExceptionMessage("column 'box' of table 'customers' has no usable property name");

        ModelNames::of([])->withStored('customers', ['box' => ['name' => 'container', 'line' => 6]], '/b.php')
            ->columnProperties->fieldOf('customers', 'box');
    }

    public function testGetSetPassesForNamesWithNoConflict(): void
    {
        $this->assertSame(
            ['id' => 'id', 'title' => 'title'],
            ModelNames::of(['getSet' => true])->columnProperties->properties('pages', ['id', 'title'])
        );
    }

    public function testNoMethodCheckRunsWithNoKey(): void
    {
        $this->assertSame(
            ['source' => 'source', 'first_name' => 'first_name', 'firstName' => 'firstName'],
            ModelNames::of([])->columnProperties->properties('pages', ['source', 'first_name', 'firstName'])
        );
    }

    public function testPropertiesGivesTheNameOfEachColumn(): void
    {
        $this->assertSame(
            ['id' => 'id', 'first_name' => 'firstName'],
            ModelNames::of(['camelCase' => true])->columnProperties->properties('users', ['id', 'first_name'])
        );
    }

    public function testTheOrderOfTheNames(): void
    {
        // --property, then the attribute, then camelCase, then the column.
        $names = ModelNames::of(['camelCase' => true])
            ->withStored(
                't',
                ['a_col' => ['name' => 'storedA', 'line' => 6], 'b_col' => ['name' => 'storedB', 'line' => 7]],
                '/b.php'
            )
            ->withGiven('t', ['a_col' => 'given']);

        $this->assertSame('given', $names->columnProperties->propertyOf('t', 'a_col'));
        $this->assertSame('storedB', $names->columnProperties->propertyOf('t', 'b_col'));
        $this->assertSame('cCol', $names->columnProperties->propertyOf('t', 'c_col'));
    }

    public function testTwoNamesThatDifferOnlyInCasePass(): void
    {
        // PHP property names are case-sensitive.
        $this->assertSame(
            ['name' => 'name', 'Name' => 'Name'],
            ModelNames::of([])->columnProperties->properties('t', ['name', 'Name'])
        );
    }

    public function testTwoNumericColumnsWithOneMethodNameStop(): void
    {
        // PHP makes a numeric column an integer key; the text names it as
        // a column.
        $names = ModelNames::of(['getSet' => true])->withGiven('t', ['1' => 'foo', '2' => 'Foo']);

        $this->expectException(ColumnsShareMethods::class);
        $this->expectExceptionMessage("columns '1' and '2' of table 't' give the same methods getFoo() and setFoo()");

        $names->columnProperties->properties('t', ['1', '2']);
    }

    /**
     * @param list<string> $columns
     *
     * @dataProvider twoPropertiesOneMethod
     */
    public function testTwoPropertiesWithOneMethodNameStop(ModelNames $names, array $columns, string $message): void
    {
        $this->expectException(ColumnsShareMethods::class);
        $this->expectExceptionMessage($message);

        $names->columnProperties->properties('people', $columns);
    }
}
