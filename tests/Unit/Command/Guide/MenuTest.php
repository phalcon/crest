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

namespace Crest\Tests\Unit\Command\Guide;

use Crest\Command\Guide\Menu;
use Crest\Commands;
use Crest\Console\Registry;
use Crest\Flavor\Flavor;
use Crest\Tests\Support\Console\FakeCommand;
use PHPUnit\Framework\TestCase;

use function array_diff;
use function array_intersect;
use function array_keys;
use function array_values;
use function sort;

final class MenuTest extends TestCase
{
    public function testACliMenuHasTheCliCommandsAndTheSharedGenerators(): void
    {
        $entries = Menu::entries(Commands::own(), Flavor::CLI);

        $this->assertArrayHasKey('make:task', $entries);
        $this->assertArrayHasKey('make:model', $entries);
        $this->assertArrayHasKey('make:database', $entries);
        $this->assertArrayHasKey('make:provider', $entries);
        $this->assertArrayNotHasKey('make:controller', $entries);
        $this->assertArrayNotHasKey('make:action', $entries);
    }

    public function testAMicroMenuHasTheHandlerCommandAndTheSharedGenerators(): void
    {
        $entries = Menu::entries(Commands::own(), Flavor::MICRO);

        $this->assertSame('Create a handler', $entries['make:handler'] ?? null);
        $this->assertArrayHasKey('make:model', $entries);
        $this->assertArrayHasKey('make:database', $entries);
        $this->assertArrayHasKey('make:provider', $entries);
        $this->assertArrayNotHasKey('make:controller', $entries);
        $this->assertArrayNotHasKey('make:action', $entries);
        $this->assertArrayNotHasKey('make:task', $entries);
    }

    public function testAnAdrMenuHasOnlyTheAdrCommands(): void
    {
        $entries = Menu::entries(Commands::own(), Flavor::ADR);

        $this->assertArrayHasKey('make:action', $entries);
        $this->assertArrayHasKey('up', $entries);
        $this->assertArrayHasKey('install', $entries);
        $this->assertArrayNotHasKey('make:model', $entries);
        $this->assertSame('Create an ADR action for a route', $entries['make:action']);
    }

    public function testAnMvcMenuHasOnlyTheMvcCommands(): void
    {
        $entries = Menu::entries(Commands::own(), Flavor::MVC);

        $this->assertArrayHasKey('make:model', $entries);
        $this->assertArrayHasKey('make:scaffold', $entries);
        $this->assertArrayNotHasKey('make:action', $entries);
    }

    public function testAPackageCommandIsInEachMenu(): void
    {
        $registry = (new Registry())->add('fake', FakeCommand::class);

        foreach (Flavor::cases() as $flavor) {
            $this->assertSame(
                ['fake' => 'A command that exists only for tests'],
                Menu::entries($registry, $flavor),
                $flavor->value
            );
        }
    }

    public function testEachNameOfTheSkipListIsAnOwnCommand(): void
    {
        $this->assertSame([], array_values(array_diff(Menu::SKIP, array_keys(Commands::own()->all()))));
    }

    public function testEachOwnCommandIsInAMenuOrOnTheSkipList(): void
    {
        $missing = array_diff(array_keys(Commands::own()->all()), Menu::SKIP);
        foreach (Flavor::cases() as $flavor) {
            $missing = array_diff($missing, array_keys(Menu::entries(Commands::own(), $flavor)));
        }

        $this->assertSame([], array_values($missing));
    }

    public function testTheMenuIsInTheOrderOfTheList(): void
    {
        $keys   = array_keys(Menu::entries(Commands::own(), Flavor::ADR));
        $sorted = $keys;
        sort($sorted);

        $this->assertSame($sorted, $keys);
    }

    public function testTheMenuLeavesOutTheSkipList(): void
    {
        foreach (Flavor::cases() as $flavor) {
            $this->assertSame(
                [],
                array_intersect(array_keys(Menu::entries(Commands::own(), $flavor)), Menu::SKIP),
                $flavor->value
            );
        }
    }
}
