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

namespace Crest\Tests\Unit\Generator\Model\Exceptions;

use Closure;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\Generator\Model\Exceptions\ModelThrowable;
use Crest\Generator\Model\Exceptions\AliasNotAName;
use Crest\Generator\Model\Exceptions\AliasTaken;
use Crest\Generator\Model\Exceptions\AliasTwice;
use Crest\Generator\Model\Exceptions\AttributeNeedsTwoStrings;
use Crest\Generator\Model\Exceptions\BaseNotValidPhp;
use Crest\Generator\Model\Exceptions\ColumnNameHasAMethod;
use Crest\Generator\Model\Exceptions\ColumnNameNotUsable;
use Crest\Generator\Model\Exceptions\ColumnsShareAProperty;
use Crest\Generator\Model\Exceptions\ColumnsShareMethods;
use Crest\Generator\Model\Exceptions\Exception;
use Crest\Generator\Model\Exceptions\ExcludedTableNotFound;
use Crest\Generator\Model\Exceptions\ExcludeWithoutTable;
use Crest\Generator\Model\Exceptions\GivenNameHasAMethod;
use Crest\Generator\Model\Exceptions\GivenNameNotUsable;
use Crest\Generator\Model\Exceptions\ModelsCamelCaseNotABool;
use Crest\Generator\Model\Exceptions\ModelsClassesNotAnArray;
use Crest\Generator\Model\Exceptions\ModelsClassesShareAClass;
use Crest\Generator\Model\Exceptions\ModelsClassNotAString;
use Crest\Generator\Model\Exceptions\ModelsClassNotUsable;
use Crest\Generator\Model\Exceptions\ModelsClassReserved;
use Crest\Generator\Model\Exceptions\ModelsGetSetNotABool;
use Crest\Generator\Model\Exceptions\ModelsNamesOneTable;
use Crest\Generator\Model\Exceptions\ModelsNotAnArray;
use Crest\Generator\Model\Exceptions\ModelsSchemaEmpty;
use Crest\Generator\Model\Exceptions\ModelsSchemaEntryNotAName;
use Crest\Generator\Model\Exceptions\ModelsSchemaNotANameOrList;
use Crest\Generator\Model\Exceptions\ModelsSchemaOnSqlite;
use Crest\Generator\Model\Exceptions\ModelsSchemaTwice;
use Crest\Generator\Model\Exceptions\ModuleFolderTwice;
use Crest\Generator\Model\Exceptions\ModuleNameNotUsable;
use Crest\Generator\Model\Exceptions\ModuleNotFound;
use Crest\Generator\Model\Exceptions\NoUsableProperty;
use Crest\Generator\Model\Exceptions\PropertyColumnNotFound;
use Crest\Generator\Model\Exceptions\PropertyColumnTwice;
use Crest\Generator\Model\Exceptions\PropertyWithoutColumn;
use Crest\Generator\Model\Exceptions\PropertyWithoutName;
use Crest\Generator\Model\Exceptions\SchemaNotInModels;
use Crest\Generator\Model\Exceptions\StoredNameNotUsable;
use Crest\Generator\Model\Exceptions\TablesGiveOneClass;
use Crest\Generator\Model\Exceptions\TwoAttributesForOne;
use Crest\Generator\Model\Exceptions\UnknownModelsKey;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Each error of the model component has its own class. Each one extends the
 * model base, so a catch of ModelThrowable catches it. It is not a console
 * error.
 */
final class ErrorsTest extends TestCase
{
    /**
     * The test makes each error, not the provider: PHPUnit counts no
     * coverage in a data provider.
     *
     * @return iterable<string, array{Closure(): Throwable, class-string, string}>
     */
    public static function errors(): iterable
    {
        yield 'property without column' => [
            static fn (): Throwable => new PropertyWithoutColumn(),
            Exception::class,
            '--property has an empty column name',
        ];
        yield 'property without name' => [
            static fn (): Throwable => new PropertyWithoutName('first_name'),
            Exception::class,
            "--property: 'first_name' has no name; use column=name",
        ];
        yield 'property column twice' => [
            static fn (): Throwable => new PropertyColumnTwice('email'),
            Exception::class,
            "--property: the column 'email' is in the list two times",
        ];
        yield 'exclude without table' => [
            static fn (): Throwable => new ExcludeWithoutTable(),
            Exception::class,
            '--exclude has an empty table name',
        ];
        yield 'models not an array' => [
            static fn (): Throwable => new ModelsNotAnArray(),
            Exception::class,
            'crest.php: models must be an array',
        ];
        yield 'unknown models key' => [
            static fn (): Throwable => new UnknownModelsKey('class'),
            Exception::class,
            "crest.php: models has an unknown key 'class'; the keys are classes, camelCase, getSet and schema",
        ];
        yield 'models classes not an array' => [
            static fn (): Throwable => new ModelsClassesNotAnArray(),
            Exception::class,
            'crest.php: models.classes must be an array of table => class',
        ];
        yield 'models camelCase not a bool' => [
            static fn (): Throwable => new ModelsCamelCaseNotABool(),
            Exception::class,
            'crest.php: models.camelCase must be true or false',
        ];
        yield 'models getSet not a bool' => [
            static fn (): Throwable => new ModelsGetSetNotABool(),
            Exception::class,
            'crest.php: models.getSet must be true or false',
        ];
        yield 'models class not a string' => [
            static fn (): Throwable => new ModelsClassNotAString('users'),
            Exception::class,
            "crest.php: models.classes: the class of 'users' must be a string",
        ];
        yield 'models class not usable' => [
            static fn (): Throwable => new ModelsClassNotUsable('users', 'My-User'),
            Exception::class,
            "crest.php: models.classes: 'users' gives 'My-User', which is not a usable class name",
        ];
        yield 'models class reserved' => [
            static fn (): Throwable => new ModelsClassReserved('lists', 'List'),
            Exception::class,
            "crest.php: models.classes: 'lists' gives the class List, but PHP reserves that name",
        ];
        yield 'models classes share a class' => [
            static fn (): Throwable => new ModelsClassesShareAClass(['people', 'users'], ['User']),
            Exception::class,
            'crest.php: models.classes: the tables people and users give the same class User',
        ];
        yield 'models classes share a class in two cases' => [
            static fn (): Throwable => new ModelsClassesShareAClass(['people', 'users'], ['USER', 'User']),
            Exception::class,
            'crest.php: models.classes: the tables people and users give the classes USER and User, '
            . 'which PHP sees as the same class',
        ];
        yield 'models names one table' => [
            static fn (): Throwable => new ModelsNamesOneTable('public.users', 'users'),
            Exception::class,
            "crest.php: models.classes: 'public.users' and 'users' name one table",
        ];
        yield 'models schema not a name or list' => [
            static fn (): Throwable => new ModelsSchemaNotANameOrList(),
            Exception::class,
            'crest.php: models.schema must be the name of a schema, or a list of names',
        ];
        yield 'models schema empty' => [
            static fn (): Throwable => new ModelsSchemaEmpty(),
            Exception::class,
            'crest.php: models.schema is an empty list; give one schema or more',
        ];
        yield 'models schema entry not a name' => [
            static fn (): Throwable => new ModelsSchemaEntryNotAName(2),
            Exception::class,
            'crest.php: models.schema: entry 2 must be the name of a schema',
        ];
        yield 'models schema twice' => [
            static fn (): Throwable => new ModelsSchemaTwice('billing'),
            Exception::class,
            "crest.php: models.schema has the schema 'billing' two times",
        ];
        yield 'models schema on sqlite' => [
            static fn (): Throwable => new ModelsSchemaOnSqlite(['public', 'billing']),
            Exception::class,
            "crest.php: models.schema is 'public, billing', but SQLite has no schemas; remove the key",
        ];
        yield 'tables give one class' => [
            static fn (): Throwable => new TablesGiveOneClass(['billing.users', 'users'], 'Users', ['billing.users']),
            Exception::class,
            "the tables billing.users and users give the class Users; add 'billing.users' to models.classes",
        ];
        yield 'tables give one class, two names' => [
            static fn (): Throwable => new TablesGiveOneClass(['a.users', 'b.users'], 'Users', ['a.users', 'b.users']),
            Exception::class,
            "the tables a.users and b.users give the class Users; add 'a.users' or 'b.users' to models.classes",
        ];
        yield 'no usable property' => [
            static fn (): Throwable => new NoUsableProperty('first name', 'users'),
            Exception::class,
            "column 'first name' of table 'users' has no usable property name",
        ];
        yield 'schema not in models' => [
            static fn (): Throwable => new SchemaNotInModels('audit', 'audit.users'),
            Exception::class,
            "the schema 'audit' of 'audit.users' is not in models.schema",
        ];
        yield 'property column not found' => [
            static fn (): Throwable => new PropertyColumnNotFound('users', 'Email', '; did you mean email?'),
            Exception::class,
            "--property: table 'users' has no column 'Email'; did you mean email?",
        ];
        yield 'columns share a property' => [
            static fn (): Throwable => new ColumnsShareAProperty('first_name', 'firstName', 'users', 'firstName'),
            Exception::class,
            "columns 'first_name' and 'firstName' of table 'users' give the same property firstName; "
            . 'give one of them another name with --property',
        ];
        yield 'given name of the model' => [
            static fn (): Throwable => new GivenNameNotUsable('email', 'source', true),
            Exception::class,
            "--property: 'email' gives 'source', which has the name of a property of Phalcon\\Mvc\\Model",
        ];
        yield 'given name not usable' => [
            static fn (): Throwable => new GivenNameNotUsable('email', '1st', false),
            Exception::class,
            "--property: 'email' gives '1st', which is not a usable property name",
        ];
        yield 'stored name not usable' => [
            static fn (): Throwable => new StoredNameNotUsable('Base.php', 16, '1st', 'is not usable'),
            Exception::class,
            "Base.php, line 16: the property name '1st' is not usable; change it",
        ];
        yield 'column name not usable' => [
            static fn (): Throwable => new ColumnNameNotUsable('1st', 'users', '1st', false),
            Exception::class,
            "column '1st' of table 'users' is not a usable property name; "
            . 'give it one with --property="1st=<name>"',
        ];
        yield 'column name of the model with camelCase' => [
            static fn (): Throwable => new ColumnNameNotUsable('dirty_state', 'users', 'dirtyState', true),
            Exception::class,
            "column 'dirty_state' of table 'users' gives 'dirtyState' with camelCase, "
            . 'which has the name of a property of Phalcon\\Mvc\\Model; '
            . 'give it another name with --property="dirty_state=<name>"',
        ];
        yield 'given name has a method' => [
            static fn (): Throwable => new GivenNameHasAMethod('source', 'getSource'),
            Exception::class,
            "--property: 'source' gives the method getSource(), which Phalcon\\Mvc\\Model has",
        ];
        yield 'column name has a method' => [
            static fn (): Throwable => new ColumnNameHasAMethod('source', 'users', 'getSource'),
            Exception::class,
            "column 'source' of table 'users' gives the method getSource(), which Phalcon\\Mvc\\Model has; "
            . 'give it another name with --property="source=<name>"',
        ];
        yield 'columns share methods' => [
            static fn (): Throwable => new ColumnsShareMethods('user_name', 'userName', 'users', 'UserName'),
            Exception::class,
            "columns 'user_name' and 'userName' of table 'users' give the same methods getUserName() "
            . 'and setUserName(); '
            . 'give one of them another name with --property',
        ];
        yield 'two attributes for one' => [
            static fn (): Throwable => new TwoAttributesForOne('Base.php', 12, 'PropertyName', 'email'),
            Exception::class,
            "Base.php, line 12: two PropertyName attributes for 'email'",
        ];
        yield 'attribute needs two strings' => [
            static fn (): Throwable => new AttributeNeedsTwoStrings('Base.php', 16, 'RelationAlias', 'key', 'alias'),
            Exception::class,
            'Base.php, line 16: a RelationAlias attribute needs two plain strings '
            . '(single quotes, or double quotes with no backslash), the key and the alias',
        ];
        yield 'alias not a name' => [
            static fn (): Throwable => new AliasNotAName('Base.php', 16, '1st'),
            Exception::class,
            "Base.php, line 16: the alias '1st' is not a valid name",
        ];
        yield 'base not valid php' => [
            static fn (): Throwable => new BaseNotValidPhp('Base.php', 'syntax error, unexpected end of file', 9),
            Exception::class,
            'Base.php is not valid PHP: syntax error, unexpected end of file on line 9',
        ];
        yield 'alias twice' => [
            static fn (): Throwable => new AliasTwice('Base.php', 14, 16, 'Customer'),
            Exception::class,
            'Base.php, lines 14 and 16: two attributes have the alias Customer; change one of them',
        ];
        yield 'alias taken' => [
            static fn (): Throwable => new AliasTaken(
                'Base.php',
                16,
                'Email',
                'belongsTo invoices(email) -> customers(email)',
                'a property'
            ),
            Exception::class,
            "Base.php, line 16: the alias Email of 'belongsTo invoices(email) -> customers(email)' "
            . 'has the name of a property; '
            . 'change it',
        ];
        yield 'excluded table not found' => [
            static fn (): Throwable => new ExcludedTableNotFound(['Users', 'logs'], '; did you mean users?'),
            Exception::class,
            '--exclude: the database has no table Users, logs; did you mean users?',
        ];
        yield 'module not found' => [
            static fn (): Throwable => new ModuleNotFound('admin', 'src/Modules/Admin', 'admin'),
            Exception::class,
            "module 'admin' was not found: no Module.php in src/Modules/Admin; run crest make:module admin first",
        ];
        yield 'module name not usable' => [
            static fn (): Throwable => new ModuleNameNotUsable('my-admin'),
            Exception::class,
            "'my-admin' is not a usable module name; expected a single name like 'admin'",
        ];
        yield 'module folder twice' => [
            static fn (): Throwable => new ModuleFolderTwice('admin', 'src/Modules', 'Admin', 'admin'),
            Exception::class,
            "two folders give the module 'admin': src/Modules/Admin and src/Modules/admin",
        ];
    }

    /**
     * The errors of errors(), with no parent and no text.
     *
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function modelErrors(): iterable
    {
        foreach (self::errors() as $name => [$make]) {
            yield $name => [$make];
        }
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider modelErrors
     */
    public function testAModelErrorIsAModelThrowableAndNotAConsoleError(Closure $make): void
    {
        $error = $make();

        $this->assertInstanceOf(ModelThrowable::class, $error);
        $this->assertNotInstanceOf(ConsoleThrowable::class, $error);
    }

    /**
     * @param Closure(): Throwable $make
     * @param class-string         $parent
     *
     * @dataProvider errors
     */
    public function testEachErrorHasItsParentAndItsText(Closure $make, string $parent, string $message): void
    {
        $error = $make();

        $this->assertInstanceOf($parent, $error);
        $this->assertSame($message, $error->getMessage());
    }
}
