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
use Crest\Generator\Model\Exceptions\TablesGiveOneClass;
use Crest\Generator\Model\ModelNames;
use PHPUnit\Framework\TestCase;

/**
 * The names of make:model (#53, spec 3.1 and 3.2): the models key of
 * crest.php, the class of a table, and the property of a column.
 */
final class ModelNamesTest extends TestCase
{
    public function testNoModelsKeyGivesTheDefaults(): void
    {
        $names = ModelNames::of([]);

        $this->assertSame('UserProfiles', $names->tableClasses->classOf('user_profiles'));
        $this->assertSame('first_name', $names->columnProperties->propertyOf('users', 'first_name'));
        $this->assertSame([], $names->tableClasses->mapped());
    }

    public function testTheWithMethodsKeepGetSet(): void
    {
        $names = ModelNames::of(['getSet' => true]);

        $this->assertTrue($names->withGiven('t', [])->settings->getSet);
        $this->assertTrue($names->withStored('t', [], '/b.php')->settings->getSet);
        $this->assertTrue($names->withFailed('t', new Exception('x'))->settings->getSet);
    }

    public function testTheWithMethodsKeepTheSchema(): void
    {
        $names = ModelNames::of(['schema' => 'billing']);

        $this->assertSame('billing', $names->withGiven('t', [])->schemaNames->schema());
        $this->assertSame('billing', $names->withStored('t', [], '/b.php')->schemaNames->schema());
        $this->assertSame('billing', $names->withFailed('t', new Exception('x'))->schemaNames->schema());

        $list = ModelNames::of(['schema' => ['public', 'billing']]);

        $this->assertSame(['public', 'billing'], $list->withGiven('t', [])->schemaNames->schemas());
        $this->assertSame(['public', 'billing'], $list->withStored('t', [], '/b.php')->schemaNames->schemas());
        $this->assertSame(['public', 'billing'], $list->withFailed('t', new Exception('x'))->schemaNames->schemas());
    }

    public function testTheWithMethodsKeepTheTables(): void
    {
        $names = ModelNames::of([])->withTables(['users', 'audit.users']);
        $calls = [
            $names->withGiven('t', []),
            $names->withStored('t', [], '/b.php'),
            $names->withFailed('t', new Exception('x')),
            $names->withTables(['users', 'audit.users']),
        ];

        foreach ($calls as $call) {
            try {
                $call->tableClasses->classOf('audit.users');
                $this->fail('The tables are lost');
            } catch (TablesGiveOneClass $exception) {
                $this->assertStringStartsWith('the tables audit.users and users', $exception->getMessage());
            }
        }
    }
}
