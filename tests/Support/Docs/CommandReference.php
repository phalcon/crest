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

namespace Crest\Tests\Support\Docs;

use Crest\Command\ProjectCommand;
use Crest\Commands;
use Crest\Console\Command\Command;
use Crest\Console\GlobalOptions;
use Crest\Console\Parsing\Definition;
use Crest\Console\Parsing\Option;
use Crest\Console\UsageRenderer;
use Crest\Creation\Skeletons;
use Crest\Flavor\Flavor;
use Crest\Identity\Tool;
use RuntimeException;

use function array_filter;
use function array_map;
use function array_values;
use function basename;
use function count;
use function file_get_contents;
use function file_put_contents;
use function glob;
use function implode;
use function in_array;
use function ksort;
use function max;
use function mb_strlen;
use function mb_strtolower;
use function preg_replace;
use function sprintf;
use function str_repeat;
use function str_replace;
use function strlen;
use function strpos;
use function strtr;
use function substr;
use function substr_count;
use function usort;
use function version_compare;

use const GLOB_ONLYDIR;

/**
 * Writes the flavor table of `introduction.mdx` and the Command reference of
 * `commands.mdx` from the command definitions, in a version folder of the
 * documentation site. Each block goes between its two markers. The rest of
 * the page does not change.
 *
 * The text uses "\n" for each line end, on each OS.
 */
final class CommandReference
{
    public const COMMANDS_END = '{/* crest:commands:end */}';

    public const COMMANDS_START = '{/* crest:commands:start */}';

    public const FLAVORS_END = '{/* crest:flavors:end */}';

    public const FLAVORS_START = '{/* crest:flavors:start */}';

    /**
     * The page of the guide for each command: the link text and the path in
     * the version. The text is the title of the page, or the heading of the
     * anchor. Null for a command that has no page.
     *
     * @var array<string, array{string, string}|null>
     */
    public const SEE = [
        'about'           => [
            'The global Crest and the project Crest',
            'how-crest-works#the-global-crest-and-the-project-crest',
        ],
        'config:show'     => ['Configuration', 'configuration'],
        'container:list'  => ['Commands that Boot the Project', 'booting'],
        'down'            => ['Running a Project', 'running'],
        'event:list'      => ['Commands that Boot the Project', 'booting'],
        'guide'           => ['Quick Start', 'quick-start'],
        'init'            => ['Adding Crest to an Existing Project', 'existing-project'],
        'install'         => ['Running a Project', 'running'],
        'list'            => null,
        'make:action'     => ['Generating Actions', 'actions'],
        'make:command'    => ['Adding Commands from a Package', 'package-commands'],
        'make:controller' => ['Generating Controllers', 'controllers'],
        'make:database'   => ['Adding a Database', 'database'],
        'make:handler'    => ['Generating Handlers', 'handlers'],
        'make:middleware' => null,
        'make:model'      => ['Generating Models', 'models'],
        'make:module'     => ['Generating Modules', 'modules'],
        'make:provider'   => null,
        'make:repository' => ['Generating Repositories', 'repositories'],
        'make:responder'  => null,
        'make:scaffold'   => ['Generating Scaffolds', 'scaffolds'],
        'make:task'       => ['Generating Tasks', 'tasks'],
        'new'             => ['Creating a Project', 'creating-a-project'],
        'route:list'      => null,
        'serve'           => ['Running a Project', 'running'],
        'stub:publish'    => ['Custom Stubs', 'stubs'],
        'up'              => ['Running a Project', 'running'],
    ];

    /**
     * @param string $version The version of the folder, for example "1.0".
     *                        The links of the "See" lines go to its pages.
     */
    public function __construct(private readonly string $version)
    {
    }

    /**
     * The anchor that GitHub gives a heading: lowercase, each character that
     * is not a letter, a digit, a space, `-` or `_` removed, then each space
     * changed to `-`.
     */
    public static function anchor(string $heading): string
    {
        return str_replace(' ', '-', (string) preg_replace('/[^\p{L}\p{N} _-]/u', '', mb_strtolower($heading)));
    }

    /**
     * Prose with a backslash before each `|`, `<`, `>`, `{` and `}`. GitHub
     * then shows the character, and MDX compiles it.
     */
    public static function escape(string $text): string
    {
        return strtr($text, ['|' => '\|', '<' => '\<', '>' => '\>', '{' => '\{', '}' => '\}']);
    }

    /**
     * The newest version of the folders `docs-<major>.<minor>` in $content.
     */
    public static function newestVersion(string $content): string
    {
        $versions = [];
        foreach (glob($content . '/docs-*', GLOB_ONLYDIR) ?: [] as $folder) {
            if (1 === preg_match('/^docs-(\d+\.\d+)$/', basename($folder), $match)) {
                $versions[] = $match[1];
            }
        }

        if ([] === $versions) {
            throw new RuntimeException(sprintf("no docs-<version> folder in '%s'", $content));
        }

        usort($versions, static fn (string $one, string $two): int => version_compare($two, $one));

        return $versions[0];
    }

    /**
     * The name of the flavor in the docs. ADR, CLI and MVC are acronyms, as
     * the cases. Micro is a word, as in Phalcon\Mvc\Micro.
     */
    private static function label(Flavor $flavor): string
    {
        return Flavor::MICRO === $flavor ? 'Micro' : $flavor->name;
    }

    /**
     * Plain text as Markdown prose: escape(), then each option (`--all`) in
     * a code span. The Phalcon site changes a bare `--` into a dash.
     */
    private static function prose(string $text): string
    {
        return (string) preg_replace('/(?<![\w`-])--[a-z][a-z-]*/', '`$0`', self::escape($text));
    }

    /**
     * The page with the Command reference written again.
     */
    public function applyCommands(string $page): string
    {
        return $this->between($page, self::COMMANDS_START, self::COMMANDS_END, $this->commands());
    }

    /**
     * The page with the flavor table written again.
     */
    public function applyFlavors(string $page): string
    {
        return $this->between($page, self::FLAVORS_START, self::FLAVORS_END, $this->flavors());
    }

    /**
     * A section for each command, sorted by name, then the global options.
     */
    public function commands(): string
    {
        $registry = Commands::own();
        $commands = $registry->all();
        $sections = [];

        ksort($commands);

        foreach ($commands as $name => $class) {
            $sections[] = $this->section(new $class(), $registry->aliasesOf($name));
        }

        $rows = array_map(
            fn (Option $option): array => [$this->flag($option), UsageRenderer::describe($option)],
            GlobalOptions::globals()->getOptions()
        );

        $rows[] = ['`' . implode('`, `', GlobalOptions::VERSION) . '`', GlobalOptions::VERSION_DESCRIPTION];

        $sections[] = '## Global options' . "\n\n" . $this->table('Option', $rows);

        return implode("\n\n", $sections);
    }

    /**
     * The table of the flavors that `new` can create: a column for each, and
     * a row for each command, sorted by name.
     */
    public function flavors(): string
    {
        $columns  = $this->columns();
        $commands = Commands::own()->all();
        $lines    = [
            '| Command | ' . implode(' | ', array_map(self::label(...), $columns)) . ' |',
            '|---' . str_repeat('|---', count($columns)) . '|',
        ];

        ksort($commands);

        foreach ($commands as $name => $class) {
            $command = new $class();
            $shown   = $command instanceof ProjectCommand ? $command->shownFlavors() : $columns;
            $cells   = array_map(
                static fn (Flavor $flavor): string => true === in_array($flavor, $shown, true) ? '✓' : '—',
                $columns
            );

            $lines[] = '| `' . $name . '` | ' . implode(' | ', $cells) . ' |';
        }

        return implode("\n", $lines);
    }

    /**
     * Writes the flavor table into `introduction.mdx` and the Command
     * reference into `commands.mdx` of $folder. True when a page changed.
     */
    public function write(string $folder): bool
    {
        $introduction = $this->writePage($folder . '/introduction.mdx', $this->applyFlavors(...));
        $commands     = $this->writePage($folder . '/commands.mdx', $this->applyCommands(...));

        return $introduction || $commands;
    }

    /**
     * The page with $content between the two markers, with an empty line
     * before and after it.
     */
    private function between(string $page, string $start, string $end, string $content): string
    {
        foreach ([$start, $end] as $marker) {
            if (1 !== substr_count($page, $marker)) {
                throw new RuntimeException(sprintf("the page must have '%s' one time", $marker));
            }
        }

        $from = (int) strpos($page, $start);
        $to   = (int) strpos($page, $end);

        if ($to < $from) {
            throw new RuntimeException(sprintf("the page has '%s' before '%s'", $end, $start));
        }

        return substr($page, 0, $from + strlen($start)) . "\n\n" . $content . "\n\n" . substr($page, $to);
    }

    /**
     * The cases of Flavor that `new` can create, in the order of the cases.
     *
     * @return list<Flavor>
     */
    private function columns(): array
    {
        return array_values(
            array_filter(
                Flavor::cases(),
                static fn (Flavor $flavor): bool => true === in_array($flavor->value, Skeletons::flavors(), true)
            )
        );
    }

    /**
     * The examples as a bash block. The comments line up as in the
     * terminal: two spaces after the longest line.
     */
    private function examples(Definition $definition): string
    {
        $lines = [];
        foreach ($definition->getExamples() as $example) {
            $lines[] = [Tool::NAME . ' ' . $example->line, $example->comment];
        }

        $width = max(0, ...array_map(static fn (array $line): int => mb_strlen($line[0]), $lines));
        $text  = array_map(
            static fn (array $line): string => '' === $line[1]
                ? $line[0]
                : $line[0] . str_repeat(' ', $width - mb_strlen($line[0]) + 2) . '# ' . $line[1],
            $lines
        );

        return "```bash\n" . implode("\n", $text) . "\n```";
    }

    /**
     * The option as the Option column shows it, with the short name.
     */
    private function flag(Option $option): string
    {
        return '`' . UsageRenderer::flag($option) . '`'
            . (null === $option->short ? '' : ', `-' . $option->short . '`');
    }

    /**
     * The line at the end of a section: the aliases, the flavors and the
     * section of the guide.
     *
     * @param list<string> $aliases
     */
    private function footer(Command $command, array $aliases): string
    {
        $name  = $command->define()->getName();
        $parts = [
            'Aliases: ' . ([] === $aliases ? 'none' : '`' . implode('`, `', $aliases) . '`'),
        ];

        $flavors = $command instanceof ProjectCommand ? $command->shownFlavors() : [];

        if ([] !== $flavors) {
            $parts[] = 'Flavors: ' . implode(', ', array_map(self::label(...), $flavors));
        }

        $see = self::SEE[$name] ?? null;

        if (null !== $see) {
            $parts[] = 'See [' . self::escape($see[0]) . '](/' . $this->version . '/' . $see[1] . ')';
        }

        return implode('. ', $parts) . '.';
    }

    /**
     * The section of one command. A block with no content does not show.
     *
     * @param list<string> $aliases
     */
    private function section(Command $command, array $aliases): string
    {
        $definition = $command->define();
        $merged     = $command->define()->merge(GlobalOptions::globals());
        $blocks     = ['## `' . $definition->getName() . '`'];

        if ('' !== $definition->getDescription()) {
            $blocks[] = self::prose($definition->getDescription());
        }

        $blocks[] = "```text\n" . UsageRenderer::synopsis(Tool::NAME, $merged) . "\n```";

        if ('' !== $definition->getHelp()) {
            $blocks[] = self::prose($definition->getHelp());
        }

        if ([] !== $definition->getArguments()) {
            $rows = [];
            foreach ($definition->getArguments() as $argument) {
                $rows[] = ['`' . $argument->name . '`', $argument->description];
            }

            $blocks[] = $this->table('Argument', $rows);
        }

        if ([] !== $definition->getOptions()) {
            $rows = [];
            foreach ($definition->getOptions() as $option) {
                $rows[] = [$this->flag($option), UsageRenderer::describe($option)];
            }

            $blocks[] = $this->table('Option', $rows);
        }

        // In code font, so a name such as <table> needs no escape.
        $rules = array_map(
            static fn (string $rule): string => '- `' . $rule . '`',
            $command->rules()->descriptions()
        );

        if ([] !== $rules) {
            $blocks[] = "Rules:\n\n" . implode("\n", $rules);
        }

        if ([] !== $definition->getExamples()) {
            $blocks[] = $this->examples($definition);
        }

        $blocks[] = $this->footer($command, $aliases);

        return implode("\n\n", $blocks);
    }

    /**
     * A table of two columns. The first cell of each row is code; the
     * second is prose, so it is escaped.
     *
     * @param list<array{string, string}> $rows
     */
    private function table(string $title, array $rows): string
    {
        $lines = ['| ' . $title . ' | Description |', '|---|---|'];

        foreach ($rows as [$code, $description]) {
            $lines[] = '| ' . $code . ' | ' . self::prose($description) . ' |';
        }

        return implode("\n", $lines);
    }

    /**
     * Writes the page that $apply gives. True when the page changed.
     *
     * @param callable(string): string $apply
     */
    private function writePage(string $file, callable $apply): bool
    {
        $page = file_get_contents($file);

        if (false === $page) {
            throw new RuntimeException(sprintf("cannot read '%s'", $file));
        }

        $updated = $apply($page);

        if ($updated === $page) {
            return false;
        }

        file_put_contents($file, $updated);

        return true;
    }
}
