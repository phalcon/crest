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

namespace Crest\Tests\Unit\Catalog;

use Crest\Catalog\StubList;
use PHPUnit\Framework\TestCase;

final class StubListTest extends TestCase
{
    public function testAFileOfTwoNamesIsOneEntry(): void
    {
        $this->assertSame(['shared/register', 'shared/model'], $this->twoNamesOneFile()->entries());
    }

    public function testANameGivesItsEntry(): void
    {
        $list = new StubList('mvc', ['controller' => 'mvc/controller', 'model' => 'shared/model']);

        $this->assertSame('shared/model', $list->entry('model'));
        $this->assertSame('mvc/controller', $list->entry('controller'));
    }

    /**
     * PHP makes a key of digits an int. A name of the file must stay a
     * string.
     */
    public function testANameOfDigitsOfAFileIsAString(): void
    {
        $list = new StubList('mvc', ['404' => 'shared/404']);

        $this->assertSame(['404'], $list->namesOf('shared/404'));
    }

    public function testANameThatTheListDoesNotHaveGivesNull(): void
    {
        $list = new StubList('adr', ['action' => 'adr/action']);

        $this->assertNull($list->entry('model'));
    }

    public function testTheEntriesAreInTheOrderOfTheList(): void
    {
        $list = new StubList('mvc', ['model' => 'shared/model', 'controller' => 'mvc/controller']);

        $this->assertSame(['shared/model', 'mvc/controller'], $list->entries());
    }

    public function testTheFlavorIsKept(): void
    {
        $this->assertSame('cli', (new StubList('cli', []))->flavor());
    }

    public function testTheNamesAreInByteOrder(): void
    {
        $list = new StubList(
            'adr',
            ['b' => 'adr/b', 'action-view' => 'adr/action-view', 'action' => 'adr/action']
        );

        $this->assertSame(['action', 'action-view', 'b'], $list->names());
    }

    public function testTheNamesOfAFileAreInByteOrder(): void
    {
        $list = $this->twoNamesOneFile();

        $this->assertSame(['database', 'provider'], $list->namesOf('shared/register'));
        $this->assertSame(['model'], $list->namesOf('shared/model'));
        $this->assertSame([], $list->namesOf('shared/none'));
    }

    /**
     * Two names share the file shared/register.
     */
    private function twoNamesOneFile(): StubList
    {
        return new StubList(
            'mvc',
            ['provider' => 'shared/register', 'model' => 'shared/model', 'database' => 'shared/register']
        );
    }
}
