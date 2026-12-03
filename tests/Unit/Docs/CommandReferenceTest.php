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

namespace Crest\Tests\Unit\Docs;

use Crest\Commands;
use Crest\Tests\Support\Docs\CommandReference;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function array_filter;
use function array_keys;
use function dirname;
use function explode;
use function file_get_contents;
use function in_array;
use function sort;

/**
 * The Command reference and the flavor table of the guide come from the
 * command definitions. `composer docs` writes them.
 */
final class CommandReferenceTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function brokenGuides(): iterable
    {
        $flavors  = CommandReference::FLAVORS_START . "\n" . CommandReference::FLAVORS_END . "\n";
        $commands = CommandReference::COMMANDS_START . "\n" . CommandReference::COMMANDS_END . "\n";

        yield 'no flavors start' => [
            CommandReference::FLAVORS_END . "\n" . $commands,
            "the guide must have '<!-- crest:flavors:start -->' one time",
        ];
        yield 'no flavors end' => [
            CommandReference::FLAVORS_START . "\n" . $commands,
            "the guide must have '<!-- crest:flavors:end -->' one time",
        ];
        yield 'no commands start' => [
            $flavors . CommandReference::COMMANDS_END . "\n",
            "the guide must have '<!-- crest:commands:start -->' one time",
        ];
        yield 'no commands end' => [
            $flavors . CommandReference::COMMANDS_START . "\n",
            "the guide must have '<!-- crest:commands:end -->' one time",
        ];
        yield 'two flavors starts' => [
            CommandReference::FLAVORS_START . "\n" . $flavors . $commands,
            "the guide must have '<!-- crest:flavors:start -->' one time",
        ];
        yield 'the flavors end first' => [
            CommandReference::FLAVORS_END . "\n" . CommandReference::FLAVORS_START . "\n" . $commands,
            "the guide has '<!-- crest:flavors:end -->' before '<!-- crest:flavors:start -->'",
        ];
        yield 'the commands end first' => [
            $flavors . CommandReference::COMMANDS_END . "\n" . CommandReference::COMMANDS_START . "\n",
            "the guide has '<!-- crest:commands:end -->' before '<!-- crest:commands:start -->'",
        ];
    }

    public function testAnchorFollowsTheRuleOfGitHub(): void
    {
        $this->assertSame(
            'the-global-crest-and-the-project-crest',
            CommandReference::anchor('The global Crest and the project Crest')
        );
        $this->assertSame('commands-after-new', CommandReference::anchor('Commands after `new`'));
        $this->assertSame('makemodel', CommandReference::anchor('`make:model`'));
    }

    public function testApplyChangesOnlyTheTextBetweenTheMarkers(): void
    {
        $reference = new CommandReference();

        $guide = "before\n"
            . CommandReference::FLAVORS_START . "\nold\n" . CommandReference::FLAVORS_END
            . "\nmiddle\n"
            . CommandReference::COMMANDS_START . "\nold\n" . CommandReference::COMMANDS_END
            . "\nafter\n";

        $expected = "before\n"
            . CommandReference::FLAVORS_START . "\n\n" . $reference->flavors() . "\n\n"
            . CommandReference::FLAVORS_END
            . "\nmiddle\n"
            . CommandReference::COMMANDS_START . "\n\n" . $reference->commands() . "\n\n"
            . CommandReference::COMMANDS_END
            . "\nafter\n";

        $this->assertSame($expected, $reference->apply($guide));
    }

    /**
     * @dataProvider brokenGuides
     */
    public function testApplyStopsOnABrokenGuide(string $guide, string $message): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($message);

        (new CommandReference())->apply($guide);
    }

    public function testEachCommandOfTheRegistryIsAKeyOfTheSeeMap(): void
    {
        $names = array_keys(Commands::registry()->all());
        $keys  = array_keys(CommandReference::SEE);

        sort($names);
        sort($keys);

        $this->assertSame($names, $keys);
    }

    public function testEachSeeHeadingIsAHeadingOfTheGuide(): void
    {
        $lines = explode("\n", $this->guide());

        foreach (array_filter(CommandReference::SEE) as $command => $heading) {
            $this->assertTrue(
                in_array('## ' . $heading, $lines, true) || in_array('### ' . $heading, $lines, true),
                $command . ': the guide has no heading "' . $heading . '"'
            );
        }
    }

    public function testEscapePutsABackslashBeforeTheSpecialCharacters(): void
    {
        $this->assertSame('a\|b \<c\> \{d\}', CommandReference::escape('a|b <c> {d}'));
    }

    public function testTheFlavorTableGivesEachFlavorThatNewCanCreate(): void
    {
        $flavors = (new CommandReference())->flavors();
        $lines   = explode("\n", $flavors);

        $this->assertSame('| Command | ADR | MVC |', $lines[0]);
        $this->assertSame('|---|---|---|', $lines[1]);
        $this->assertContains('| `make:action` | ✓ | — |', $lines);
        $this->assertContains('| `make:model` | — | ✓ |', $lines);
        $this->assertContains('| `about` | ✓ | ✓ |', $lines);
        $this->assertContains('| `config:show` | ✓ | ✓ |', $lines);
    }

    public function testTheGlobalOptionsTableHasTheVersionRow(): void
    {
        $commands = (new CommandReference())->commands();

        $this->assertStringContainsString("| `--version`, `-V` | Show the version |", $commands);
        $this->assertStringContainsString("| `--help`, `-h` | Show this help |", $commands);
    }

    public function testTheGuideIsTheSameAsTheDefinitions(): void
    {
        $guide = $this->guide();

        $this->assertSame(
            (new CommandReference())->apply($guide),
            $guide,
            'docs/index.md is not the same as the command definitions; run composer docs'
        );
    }

    public function testTheReferenceEscapesTheTextOfACommand(): void
    {
        $commands = (new CommandReference())->commands();

        $this->assertStringContainsString('/company/\{id\}', $commands);
        $this->assertStringContainsString('\<path\>/index', $commands);
    }

    public function testTheReferenceHasNoCarriageReturn(): void
    {
        $reference = new CommandReference();

        $this->assertStringNotContainsString("\r", $reference->commands() . $reference->flavors());
    }

    public function testTheReferencePutsTheOptionsOfTheProseInCodeSpans(): void
    {
        // The Phalcon site changes a bare -- into a dash (smart punctuation).
        $commands = (new CommandReference())->commands();

        $this->assertStringContainsString('or from each table with `--all` (relations', $commands);
        $this->assertStringContainsString('| With `--all`: the tables to skip', $commands);
        $this->assertStringContainsString('`--no-interaction` accepts all the proposals', $commands);
        $this->assertStringContainsString('working directory, or in `--directory`.', $commands);
    }

    private function guide(): string
    {
        return (string) file_get_contents(dirname(__DIR__, 3) . '/docs/index.md');
    }
}
