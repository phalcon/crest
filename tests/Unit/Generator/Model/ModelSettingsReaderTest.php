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

use Crest\Generator\Model\Exceptions\Exception;
use Crest\Generator\Model\ModelSettingsReader;
use PHPUnit\Framework\TestCase;

/**
 * The models key of crest.php (#53, spec 3.1): the checks, and the values that it gives.
 */
final class ModelSettingsReaderTest extends TestCase
{
    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function badModelsKeys(): iterable
    {
        yield 'not an array' => ['yes', 'crest.php: models must be an array'];
        yield 'an unknown key' => [
            ['camelcase' => true],
            "crest.php: models has an unknown key 'camelcase'; the keys are classes, camelCase, getSet and schema",
        ];
        yield 'a list' => [
            [true],
            "crest.php: models has an unknown key '0'; the keys are classes, camelCase, getSet and schema",
        ];
        yield 'classes that are not an array' => [
            ['classes' => 'users'],
            'crest.php: models.classes must be an array of table => class',
        ];
        yield 'a class that is not a string' => [
            ['classes' => ['users' => 1]],
            "crest.php: models.classes: the class of 'users' must be a string",
        ];
        yield 'a class that is not a name' => [
            ['classes' => ['user-profiles' => 'User Profile']],
            "crest.php: models.classes: 'user-profiles' gives 'User Profile', which is not a usable class name",
        ];
        yield 'a reserved class' => [
            ['classes' => ['lists' => 'LIST']],
            "crest.php: models.classes: 'lists' gives the class LIST, but PHP reserves that name",
        ];
        yield 'two tables, one class' => [
            ['classes' => ['users' => 'User', 'accounts' => 'User']],
            'crest.php: models.classes: the tables accounts and users give the same class User',
        ];
        yield 'two tables, one class, after a line with its own class' => [
            ['classes' => ['orders' => 'Order', 'users' => 'User', 'accounts' => 'User']],
            'crest.php: models.classes: the tables accounts and users give the same class User',
        ];
        yield 'two tables, one class in two cases' => [
            ['classes' => ['users' => 'User', 'members' => 'USER']],
            'crest.php: models.classes: the tables members and users give the classes USER and User, '
            . 'which PHP sees as the same class',
        ];
        yield 'camelCase that is not a boolean' => [
            ['camelCase' => 'yes'],
            'crest.php: models.camelCase must be true or false',
        ];
        yield 'getSet that is not a boolean' => [
            ['getSet' => 'yes'],
            'crest.php: models.getSet must be true or false',
        ];

        $message = 'crest.php: models.schema must be the name of a schema, or a list of names';

        yield 'a schema that is not a string' => [['schema' => 1], $message];
        yield 'an empty schema' => [['schema' => ''], $message];
        yield 'a schema of spaces' => [['schema' => '  '], $message];
        yield 'a schema for each table' => [['schema' => ['invoices' => 'billing']], $message];
        yield 'an empty list' => [
            ['schema' => []],
            'crest.php: models.schema is an empty list; give one schema or more',
        ];
        yield 'an empty entry' => [
            ['schema' => ['public', ' ']],
            'crest.php: models.schema: entry 2 must be the name of a schema',
        ];
        yield 'an entry that is not a string' => [
            ['schema' => ['public', 1]],
            'crest.php: models.schema: entry 2 must be the name of a schema',
        ];
        yield 'a table two times in classes' => [
            ['schema' => ['public', 'billing'], 'classes' => ['users' => 'Person', 'public.users' => 'Member']],
            "crest.php: models.classes: 'users' and 'public.users' name one table",
        ];
        yield 'a schema two times' => [
            ['schema' => ['Public', 'billing', 'PUBLIC']],
            "crest.php: models.schema has the schema 'PUBLIC' two times",
        ];
    }

    /**
     * @dataProvider badModelsKeys
     */
    public function testABadModelsKeyStops(mixed $models, string $message): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage($message);

        ModelSettingsReader::read($models);
    }

    public function testCamelCaseGivesTheValue(): void
    {
        // A null value counts as no value (#53).
        $this->assertTrue(ModelSettingsReader::read(['camelCase' => true])->camelCase);
        $this->assertFalse(ModelSettingsReader::read(['camelCase' => false])->camelCase);
        $this->assertFalse(ModelSettingsReader::read(['camelCase' => null])->camelCase);
        $this->assertFalse(ModelSettingsReader::read([])->camelCase);
    }

    public function testGetSetGivesTheValue(): void
    {
        $this->assertTrue(ModelSettingsReader::read(['getSet' => true])->getSet);
        $this->assertFalse(ModelSettingsReader::read(['getSet' => false])->getSet);
    }

    public function testGetSetIsOffByDefault(): void
    {
        // A null value counts as no value, as for camelCase.
        $this->assertFalse(ModelSettingsReader::read([])->getSet);
        $this->assertFalse(ModelSettingsReader::read(['getSet' => null])->getSet);
    }
}
