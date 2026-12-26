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
use Crest\Identity\Tool;
use Crest\Tests\Support\Console\FakeCommand;
use Crest\Tests\Support\Docs\CommandReference;
use Crest\Tests\Support\InstalledPackages;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function array_filter;
use function array_keys;
use function count;
use function dirname;
use function explode;
use function file_get_contents;
use function file_put_contents;
use function is_file;
use function mkdir;
use function preg_quote;
use function sort;

/**
 * The Command reference and the flavor table of the documentation site come
 * from the command definitions. `composer docs` writes them into the pages of
 * the newest version folder.
 */
final class CommandReferenceTest extends TestCase
{
    use InstalledPackages;
    use ScratchDirectory;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('command-reference');
    }

    protected function tearDown(): void
    {
        $this->uninstallPackages();
        $this->removeScratchDirectory();
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function brokenPages(): iterable
    {
        yield 'no flavors start' => [
            'applyFlavors',
            CommandReference::FLAVORS_END . "\n",
            "the page must have '{/* crest:flavors:start */}' one time",
        ];
        yield 'no flavors end' => [
            'applyFlavors',
            CommandReference::FLAVORS_START . "\n",
            "the page must have '{/* crest:flavors:end */}' one time",
        ];
        yield 'no commands start' => [
            'applyCommands',
            CommandReference::COMMANDS_END . "\n",
            "the page must have '{/* crest:commands:start */}' one time",
        ];
        yield 'no commands end' => [
            'applyCommands',
            CommandReference::COMMANDS_START . "\n",
            "the page must have '{/* crest:commands:end */}' one time",
        ];
        yield 'two flavors starts' => [
            'applyFlavors',
            CommandReference::FLAVORS_START . "\n" . CommandReference::FLAVORS_START . "\n"
                . CommandReference::FLAVORS_END . "\n",
            "the page must have '{/* crest:flavors:start */}' one time",
        ];
        yield 'the flavors end first' => [
            'applyFlavors',
            CommandReference::FLAVORS_END . "\n" . CommandReference::FLAVORS_START . "\n",
            "the page has '{/* crest:flavors:end */}' before '{/* crest:flavors:start */}'",
        ];
        yield 'the commands end first' => [
            'applyCommands',
            CommandReference::COMMANDS_END . "\n" . CommandReference::COMMANDS_START . "\n",
            "the page has '{/* crest:commands:end */}' before '{/* crest:commands:start */}'",
        ];
    }

    public function testACommandWithNoRulesHasNoRulesBlock(): void
    {
        $sections = explode("\n## ", (new CommandReference('1.0'))->commands());

        $this->assertStringStartsWith('## `about`', $sections[0]);
        $this->assertStringNotContainsString('Rules:', $sections[0]);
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

    public function testApplyCommandsChangesOnlyTheTextBetweenItsMarkers(): void
    {
        $reference = new CommandReference('1.0');

        $page = "before\n" . CommandReference::COMMANDS_START . "\nold\n" . CommandReference::COMMANDS_END
            . "\nafter\n";

        $expected = "before\n" . CommandReference::COMMANDS_START . "\n\n" . $reference->commands() . "\n\n"
            . CommandReference::COMMANDS_END . "\nafter\n";

        $this->assertSame($expected, $reference->applyCommands($page));
    }

    public function testApplyFlavorsChangesOnlyTheTextBetweenItsMarkers(): void
    {
        $reference = new CommandReference('1.0');

        $page = "before\n" . CommandReference::FLAVORS_START . "\nold\n" . CommandReference::FLAVORS_END
            . "\nafter\n";

        $expected = "before\n" . CommandReference::FLAVORS_START . "\n\n" . $reference->flavors() . "\n\n"
            . CommandReference::FLAVORS_END . "\nafter\n";

        $this->assertSame($expected, $reference->applyFlavors($page));
    }

    /**
     * @dataProvider brokenPages
     */
    public function testApplyStopsOnABrokenPage(string $method, string $page, string $message): void
    {
        $reference = new CommandReference('1.0');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($message);

        if ('applyFlavors' === $method) {
            $reference->applyFlavors($page);
        } else {
            $reference->applyCommands($page);
        }
    }

    public function testEachCommandOfTheRegistryIsAKeyOfTheSeeMap(): void
    {
        $names = array_keys(Commands::own()->all());
        $keys  = array_keys(CommandReference::SEE);

        sort($names);
        sort($keys);

        $this->assertSame($names, $keys);
    }

    public function testEachSeeLinkIsAPageOrAHeadingOfTheGuide(): void
    {
        foreach (array_filter(CommandReference::SEE) as $command => [$text, $path]) {
            $parts = explode('#', $path, 2);
            $page  = $this->page($parts[0] . '.mdx');

            $this->assertNotSame('', $page, $command . ': the guide has no page "' . $parts[0] . '"');

            if (1 === count($parts)) {
                $this->assertContains(
                    'title: "' . $text . '"',
                    explode("\n", $page),
                    $command . ': the page "' . $parts[0] . '" does not have the title "' . $text . '"'
                );

                continue;
            }

            $this->assertSame($parts[1], CommandReference::anchor($text), $command . ': the anchor of "' . $text . '"');
            $this->assertMatchesRegularExpression(
                '/^#{2,6} ' . preg_quote($text, '/') . '$/m',
                $page,
                $command . ': the page "' . $parts[0] . '" has no heading "' . $text . '"'
            );
        }
    }

    public function testEscapePutsABackslashBeforeTheSpecialCharacters(): void
    {
        $this->assertSame('a\|b \<c\> \{d\}', CommandReference::escape('a|b <c> {d}'));
    }

    public function testNewestVersionIsTheHighestVersionFolder(): void
    {
        foreach (['docs', 'docs-1.0', 'docs-1.9', 'docs-1.10', 'partials'] as $folder) {
            mkdir($this->root . '/' . $folder, 0o775, true);
        }

        $this->assertSame('1.10', CommandReference::newestVersion($this->root));
    }

    public function testNewestVersionStopsWithNoVersionFolder(): void
    {
        mkdir($this->root . '/docs', 0o775, true);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("no docs-<version> folder in '" . $this->root . "'");

        CommandReference::newestVersion($this->root);
    }

    public function testTheAboutSectionIsTheSameAsItsTemplate(): void
    {
        // A section with no option table, the aliases in code spans and a
        // "See" link to a heading.
        $this->assertStringContainsString(
            "## `about`\n\n"
            . "Show environment and version information\n\n"
            . "```text\ncrest about [options]\n```\n\n"
            . 'Shows the environment and version report. In a project, a global crest gives this command to the '
            . "crest of the project (vendor/bin/crest), with the same arguments.\n\n"
            . "```bash\ncrest about\n```\n\n"
            . 'Aliases: `info`, `i`. See [The global Crest and the project Crest]'
            . "(/1.0/how-crest-works#the-global-crest-and-the-project-crest).\n\n",
            (new CommandReference('1.0'))->commands()
        );
    }

    public function testTheCommandsHaveHeadingsOfTheSecondLevel(): void
    {
        $commands = (new CommandReference('1.0'))->commands();

        $this->assertStringStartsWith("## `about`\n", $commands);
        $this->assertStringContainsString("\n## Global options\n", $commands);
        $this->assertStringNotContainsString('###', $commands);
    }

    public function testTheDownSectionIsTheSameAsItsTemplate(): void
    {
        // A section with an option table, examples with aligned comments,
        // no aliases and a "See" link to a page.
        $this->assertStringContainsString(
            "## `down`\n\n"
            . "Stop and remove the project containers\n\n"
            . "```text\ncrest down [options]\n```\n\n"
            . 'Stops and removes the containers of the project with docker compose. Run it with a crest outside '
            . "the vendor folder of the project, for example the global crest or the launcher ./crest.\n\n"
            . "| Option | Description |\n|---|---|\n| `--volumes` | Remove the named volumes too |\n\n"
            . "```bash\ncrest down\ncrest down --volumes  # also remove the named volumes\n```\n\n"
            . "Aliases: none. See [Running a Project](/1.0/running).\n\n",
            (new CommandReference('1.0'))->commands()
        );
    }

    public function testTheFlavorTableGivesEachFlavorThatNewCanCreate(): void
    {
        $flavors = (new CommandReference('1.0'))->flavors();
        $lines   = explode("\n", $flavors);

        $this->assertSame('| Command | ADR | CLI | Micro | MVC |', $lines[0]);
        $this->assertSame('|---|---|---|---|---|', $lines[1]);
        $this->assertContains('| `make:action` | ✓ | — | — | — |', $lines);
        $this->assertContains('| `make:controller` | — | — | — | ✓ |', $lines);
        $this->assertContains('| `make:task` | — | ✓ | — | — |', $lines);
        $this->assertContains('| `make:handler` | — | — | ✓ | — |', $lines);
        $this->assertContains('| `make:model` | — | ✓ | ✓ | ✓ |', $lines);
        $this->assertContains('| `make:provider` | ✓ | ✓ | ✓ | ✓ |', $lines);
        $this->assertContains('| `about` | ✓ | ✓ | ✓ | ✓ |', $lines);
        $this->assertContains('| `config:show` | ✓ | ✓ | ✓ | ✓ |', $lines);
    }

    public function testTheGlobalOptionsTableHasTheVersionRow(): void
    {
        $commands = (new CommandReference('1.0'))->commands();

        $this->assertStringContainsString("| `--version`, `-V` | Show the version |", $commands);
        $this->assertStringContainsString("| `--help`, `-h` | Show this help |", $commands);
    }

    public function testTheMicroFlavorIsAWordAndTheOthersAreAcronyms(): void
    {
        // stub:publish runs in each flavor.
        $this->assertStringContainsString(
            'Flavors: ADR, CLI, Micro, MVC. See [Custom Stubs](/1.0/stubs).',
            (new CommandReference('1.0'))->commands()
        );
    }

    public function testThePagesAreTheSameAsTheDefinitions(): void
    {
        $reference    = new CommandReference($this->version());
        $introduction = $this->page('introduction.mdx');
        $commands     = $this->page('commands.mdx');

        $this->assertSame(
            $reference->applyFlavors($introduction),
            $introduction,
            'introduction.mdx is not the same as the command definitions; run composer docs'
        );
        $this->assertSame(
            $reference->applyCommands($commands),
            $commands,
            'commands.mdx is not the same as the command definitions; run composer docs'
        );
    }

    public function testTheProseHasNoCharacterThatMarkdownReads(): void
    {
        // escape() covers | < > { }. A help text with *, _, [ or \ outside a
        // code span renders in another way: escape it in the generator first.
        // An underscore in a word (APP_PORT) is not emphasis.
        $reference = new CommandReference('1.0');
        $prose     = preg_replace(
            ['/^```.*?^```$/ms', '/`[^`]*`/', '/See \[[^\]]*\]\([^)]*\)/', '/\\\\[|<>{}]/'],
            '',
            $reference->commands() . "\n" . $reference->flavors()
        );

        $this->assertDoesNotMatchRegularExpression(
            '/[*\[\\\\]|(?<![\p{L}\p{N}])_|_(?![\p{L}\p{N}])/u',
            (string) $prose
        );
    }

    public function testTheReferenceEscapesTheTextOfACommand(): void
    {
        $commands = (new CommandReference('1.0'))->commands();

        $this->assertStringContainsString('/company/\{id\}', $commands);
        $this->assertStringContainsString('\<path\>/index', $commands);
    }

    public function testTheReferenceHasNoCarriageReturn(): void
    {
        $reference = new CommandReference('1.0');

        $this->assertStringNotContainsString("\r", $reference->commands() . $reference->flavors());
    }

    public function testTheReferenceHasOnlyTheCommandsOfCrest(): void
    {
        // A package in the vendor folder adds a command (extra.crest.commands):
        // the guide documents the commands of crest only.
        $this->installPackages($this->root, [[Tool::KEY => ['commands' => ['zz:package' => FakeCommand::class]]]]);

        $reference = new CommandReference('1.0');

        $this->assertStringNotContainsString('zz:package', $reference->flavors());
        $this->assertStringNotContainsString('## `fake`', $reference->commands());
    }

    public function testTheReferencePutsTheOptionsOfTheProseInCodeSpans(): void
    {
        // The Phalcon site changes a bare -- into a dash (smart punctuation).
        $commands = (new CommandReference('1.0'))->commands();

        $this->assertStringContainsString('or from each table with `--all` (relations', $commands);
        $this->assertStringContainsString('and DbProvider with `--database` |', $commands);
        $this->assertStringContainsString('`--no-interaction` accepts all the proposals', $commands);
        $this->assertStringContainsString('working directory, or in `--directory`.', $commands);
    }

    public function testTheRulesShowAfterTheOptions(): void
    {
        // In code font, so a name such as <table> needs no escape.
        $this->assertStringContainsString(
            "| `--force` | Overwrite an existing action |\n\n"
            . "Rules:\n\n"
            . "- `--responder: json or view`\n"
            . "- `--stub, --responder: not both`\n\n"
            . "```bash\ncrest make:action GET /company/all\n",
            (new CommandReference('1.0'))->commands()
        );
    }

    public function testTheSeeLinkGoesToThePageOfTheVersion(): void
    {
        $commands = (new CommandReference('1.0'))->commands();

        $this->assertStringContainsString('See [Running a Project](/1.0/running).', $commands);
        $this->assertStringContainsString(
            'See [The global Crest and the project Crest]'
                . '(/1.0/how-crest-works#the-global-crest-and-the-project-crest).',
            $commands
        );
        $this->assertStringContainsString(
            'See [Running a Project](/2.0/running).',
            (new CommandReference('2.0'))->commands()
        );
    }

    public function testWriteWritesBothPagesAndChangesNothingOnTheSecondRun(): void
    {
        $flavors   = CommandReference::FLAVORS_START . "\n" . CommandReference::FLAVORS_END . "\n";
        $commands  = CommandReference::COMMANDS_START . "\n" . CommandReference::COMMANDS_END . "\n";
        $reference = new CommandReference('1.0');

        file_put_contents($this->root . '/introduction.mdx', $flavors);
        file_put_contents($this->root . '/commands.mdx', $commands);

        $this->assertTrue($reference->write($this->root));
        $this->assertSame(
            $reference->applyFlavors($flavors),
            file_get_contents($this->root . '/introduction.mdx')
        );
        $this->assertSame(
            $reference->applyCommands($commands),
            file_get_contents($this->root . '/commands.mdx')
        );
        $this->assertFalse($reference->write($this->root));
    }

    /**
     * A page of the newest version folder, or '' when it does not exist.
     */
    private function page(string $name): string
    {
        $file = dirname(__DIR__, 3) . '/docs/src/content/docs-' . $this->version() . '/' . $name;

        return true === is_file($file) ? (string) file_get_contents($file) : '';
    }

    private function version(): string
    {
        return CommandReference::newestVersion(dirname(__DIR__, 3) . '/docs/src/content');
    }
}
