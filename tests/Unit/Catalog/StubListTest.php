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
    public function testANameGivesItsEntry(): void
    {
        $list = new StubList('mvc', ['controller' => 'mvc/controller', 'model' => 'shared/model']);

        $this->assertSame('shared/model', $list->entry('model'));
        $this->assertSame('mvc/controller', $list->entry('controller'));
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
}
