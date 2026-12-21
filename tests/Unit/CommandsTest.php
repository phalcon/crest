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

namespace Crest\Tests\Unit;

use Crest\Command\ServeCommand;
use Crest\Commands;
use Crest\Console\Command\Command;
use Crest\Console\Exceptions\Exception;
use Crest\Console\GlobalOptions;
use Crest\Contracts\Command\TakesATable;
use PHPUnit\Framework\TestCase;

use function array_column;
use function array_keys;
use function sort;
use function sprintf;

final class CommandsTest extends TestCase
{
    /**
     * @return iterable<string, array{class-string<Command>}>
     */
    public static function registeredCommands(): iterable
    {
        foreach (Commands::registry()->all() as $name => $class) {
            yield $name => [$class];
        }
    }

    public function testAliasesAreNotListedAsCommands(): void
    {
        $this->assertSame(
            [
                'about',
                'config:show',
                'container:list',
                'down',
                'event:list',
                'guide',
                'init',
                'install',
                'list',
                'make:action',
                'make:command',
                'make:controller',
                'make:database',
                'make:middleware',
                'make:model',
                'make:module',
                'make:provider',
                'make:repository',
                'make:responder',
                'make:scaffold',
                'new',
                'route:list',
                'serve',
                'stub:publish',
                'up',
            ],
            array_keys(Commands::registry()->all())
        );
    }

    /**
     * @dataProvider registeredCommands
     *
     * @param class-string<Command> $class
     */
    public function testEachCommandHasAHelpTextAndAnExample(string $class): void
    {
        $definition = (new $class())->define();

        $this->assertNotSame('', $definition->getHelp(), sprintf('%s has no help text', $definition->getName()));
        $this->assertNotSame([], $definition->getExamples(), sprintf('%s has no example', $definition->getName()));
    }

    public function testEveryRegisteredCommandNamesItselfConsistently(): void
    {
        foreach (Commands::registry()->all() as $name => $class) {
            $command = new $class();

            $this->assertSame(
                $name,
                $command->define()->getName(),
                sprintf(
                    '%s is registered as "%s" but names itself "%s"',
                    $class,
                    $name,
                    $command->define()->getName()
                )
            );
        }
    }

    public function testRegistryIsSeeded(): void
    {
        $this->assertNotSame([], Commands::registry()->all());
    }

    public function testRegistryNamesThePackageThatProvidesMigrationCommands(): void
    {
        // phalcon/migrations is not installed here. Crest cannot require it,
        // not even for a test, because it needs PHP 8.2.
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("unknown command 'migration:run'; provided by phalcon/migrations");

        Commands::registry()->get('migration:run');
    }

    public function testRegistryResolvesTheAboutAliases(): void
    {
        $registry = Commands::registry();

        $this->assertTrue($registry->has('about'));
        $this->assertTrue($registry->has('info'));
        $this->assertTrue($registry->has('i'));
    }

    public function testRegistryResolvesTheListAliases(): void
    {
        // devtools offered all three spellings; retiring it means answering to
        // each of them.
        $registry = Commands::registry();

        $this->assertTrue($registry->has('list'));
        $this->assertTrue($registry->has('commands'));
        $this->assertTrue($registry->has('enumerate'));
    }

    public function testRegistryResolvesTheServeAlias(): void
    {
        // devtools answered to `server` too.
        $this->assertSame(ServeCommand::class, Commands::registry()->get('server'));
    }

    public function testTheCommandsThatTakeATable(): void
    {
        $names = [];

        foreach (Commands::registry()->all() as $name => $class) {
            $command = new $class();

            if ($command instanceof TakesATable) {
                $names[] = $name;

                // guide offers the tables for each argument of the command.
                $this->assertSame(
                    ['table'],
                    array_column($command->define()->getArguments(), 'name'),
                    sprintf('%s must have only the argument <table>', $name)
                );
            }
        }

        sort($names);

        $this->assertSame(['make:model', 'make:repository', 'make:scaffold'], $names);
    }

    public function testTheDefaultCommandIsList(): void
    {
        // `crest` and `crest list` are the same listing.
        $this->assertSame('list', Commands::registry()->defaultName());
    }

    public function testTheHostCommandsAreTheComposeCommandsAndTheWriters(): void
    {
        $this->assertSame(['down', 'install', 'up'], Commands::COMPOSE);
        $this->assertSame(['down', 'install', 'up', 'init', 'new'], Commands::HOST);
        $this->assertSame(['serve', 'server'], Commands::ON_HOST);
    }

    /**
     * @dataProvider registeredCommands
     *
     * @param class-string<Command> $class
     */
    public function testTheRulesOfEachCommandNameItsOwnArgumentsAndOptions(string $class): void
    {
        // A wrong name is a programming error. The kernel finds it only when
        // a user runs the command, so this test finds it first.
        $command = new $class();

        $command->rules()->verify($command->define()->merge(GlobalOptions::globals()));

        $this->addToAssertionCount(1);
    }
}
