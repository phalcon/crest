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

namespace Crest\Console;

use Crest\Console\Exceptions\Exception;
use Crest\Console\Parsing\Definition;
use Crest\Console\Parsing\Option;
use Crest\Console\Parsing\OptionMode;

use function array_combine;
use function array_fill_keys;
use function array_keys;
use function array_map;
use function array_slice;
use function array_values;
use function count;
use function explode;
use function fgets;
use function fwrite;
use function getenv;
use function implode;
use function in_array;
use function is_bool;
use function is_scalar;
use function ksort;
use function max;
use function mb_strlen;
use function preg_quote;
use function preg_replace_callback;
use function range;
use function rtrim;
use function sprintf;
use function str_pad;
use function stream_isatty;
use function strlen;
use function strtolower;
use function strtr;
use function trim;

use const PHP_EOL;
use const STDERR;
use const STDIN;
use const STDOUT;
use const STR_PAD_LEFT;

/**
 * Everything the console writes goes through here, and the answers to its
 * questions come in here. The input stream and the two output streams are
 * injected so the whole kernel is testable against php://memory with no
 * process spawning.
 *
 * A command uses ask(), choice(), error(), line(), success(), table() and
 * write(). The other public methods are for the tool itself.
 *
 * @api
 */
final class Output
{
    public const COLOR_GREEN  = "\033[32m";

    public const COLOR_ORANGE = "\033[38;5;208m";

    public const COLOR_RED    = "\033[31m";

    public const COLOR_RESET  = "\033[0m";

    /**
     * The glyph a banner opens with. Named for its shape rather than for any
     * one tool.
     */
    public const MARK = '⟩⟩⟩';

    /**
     * The pattern of the folder that alias() changes. Null for no alias.
     */
    private ?string $aliasPattern = null;

    private string $aliasTo = '';

    private bool $decorated;

    private bool $interactive;

    /** @var resource */
    private $stderr;

    /** @var resource */
    private $stdin;

    /** @var resource */
    private $stdout;

    /**
     * @param resource  $stdout
     * @param resource  $stderr
     * @param bool|null $decorated   Null auto-detects from NO_COLOR and tty.
     * @param resource  $stdin
     * @param bool|null $interactive Null asks questions only when stdin is a
     *                               terminal.
     */
    public function __construct(
        $stdout = STDOUT,
        $stderr = STDERR,
        ?bool $decorated = null,
        $stdin = STDIN,
        ?bool $interactive = null,
    ) {
        $this->stdout      = $stdout;
        $this->stderr      = $stderr;
        $this->stdin       = $stdin;
        $this->decorated   = $decorated ?? $this->detectDecoration($stdout);
        $this->interactive = $interactive ?? stream_isatty($stdin);
    }

    /**
     * The description of an option, then its default. Only a default that is
     * a string that is not empty, an int or a float shows. A full stop at the
     * end of the description is not written two times.
     *
     * @internal Only the tool itself uses it. A command does not.
     */
    public static function describe(Option $option): string
    {
        $value = $option->default;

        if (true === is_bool($value) || false === is_scalar($value) || '' === $value) {
            return $option->description;
        }

        $default = 'Default: ' . $value;

        return '' === $option->description ? $default : rtrim($option->description, '.') . '. ' . $default;
    }

    /**
     * The long name of an option and the marker of its value, without the
     * short name: `--force`, `--exclude=<value>`, `--output[=<value>]` or
     * `--fields=<value,...>`.
     *
     * @internal Only the tool itself uses it. A command does not.
     */
    public static function flag(Option $option): string
    {
        return '--' . $option->name . match ($option->mode) {
            OptionMode::None     => '',
            OptionMode::Required => '=<value>',
            OptionMode::Optional => '[=<value>]',
            OptionMode::List     => '=<value,...>',
        };
    }

    /**
     * The usage line without its prefix: the tool, the command, the
     * arguments, and `[options]` when the command has options.
     *
     * @internal Only the tool itself uses it. A command does not.
     */
    public static function synopsis(string $tool, Definition $definition): string
    {
        $line = $tool . ' ' . $definition->getName();

        foreach ($definition->getArguments() as $argument) {
            $line .= true === $argument->required
                ? ' <' . $argument->name . '>'
                : ' [' . $argument->name . ']';
        }

        if ([] !== $definition->getOptions()) {
            $line .= ' [options]';
        }

        return $line;
    }

    /**
     * The keys that an answer of pick() names, in the order of the list:
     * numbers of $byNumber separated by commas. An empty answer names no key.
     * Null for an answer that is not such a list.
     *
     * @param array<int, string> $byNumber Number => key.
     *
     * @return list<string>|null
     */
    private static function picked(string $answer, array $byNumber): ?array
    {
        if ('' === $answer) {
            return [];
        }

        $picked = [];
        foreach (explode(',', $answer) as $part) {
            $number = trim($part);
            if (false === isset($byNumber[$number])) {
                return null;
            }

            $picked[$number] = $byNumber[$number];
        }

        ksort($picked);

        return array_values($picked);
    }

    /**
     * Shows the folder $from as $to in each text that this class writes. A
     * process in a container uses it to show the host path of its folder.
     * Only a whole folder changes: `/srv` and `/srv/a` do, `/srv-old` and
     * `/x/srv` do not. An empty $from or the root folder gives no alias.
     *
     * @internal Only the tool itself uses it. A command does not.
     */
    public function alias(string $from, string $to): void
    {
        $this->aliasPattern = null;
        $this->aliasTo      = $to;

        if ('' === $from || '/' === $from) {
            return;
        }

        $this->aliasPattern = '#(?<![\w./-])' . preg_quote($from, '#') . '(?![\w.-])#u';
    }

    /**
     * Asks for a value and returns the answer. An empty answer gives the
     * default. When the run is not interactive, nothing is asked and the
     * default is the answer. The question goes to stderr, as the errors do:
     * a redirect of stdout keeps it on the terminal, and out of the file.
     *
     * The check returns null for a good answer, or the error text. An
     * interactive run shows the error and asks again. A run that is not
     * interactive cannot ask again, so the error stops the command.
     *
     * @param (callable(string): ?string)|null $check
     */
    public function ask(string $question, string $default, ?callable $check = null): string
    {
        while (true) {
            $answer = $default;

            if (true === $this->interactive) {
                fwrite(
                    $this->stderr,
                    $this->aliased('' === $default ? $question . ': ' : $question . ' [' . $default . ']: ')
                );
                $answer = $this->answer($default);
            }

            $error = null === $check ? null : $check($answer);

            if (null === $error) {
                return $answer;
            }

            if (false === $this->interactive) {
                throw new Exception($error);
            }

            $this->error($error);
        }
    }

    /**
     * The identity line a run opens with: the chevron mark, then whatever the
     * caller puts after it - by convention the tool name and its version.
     *
     * The mark is colored through decorate() rather than carrying its own
     * escapes, so a piped run or one with NO_COLOR set gets the glyph and no
     * control codes.
     *
     * @internal Only the tool itself uses it. A command does not.
     */
    public function banner(string $text): void
    {
        $this->line($this->decorate(self::MARK, self::COLOR_ORANGE) . ' ' . $text);
    }

    /**
     * Asks for one of the options. The case of the answer does not matter:
     * the result is the option as the list spells it. Another answer is an
     * error.
     *
     * @param list<string> $options
     */
    public function choice(string $question, array $options, string $default): string
    {
        $list    = implode(', ', $options);
        $byLower = array_combine(array_map(strtolower(...), $options), $options);

        $answer = $this->ask(
            $question . ' (' . $list . ')',
            $default,
            static fn (string $answer): ?string => true === isset($byLower[strtolower($answer)])
                ? null
                : sprintf("'%s' is not one of: %s", $answer, $list)
        );

        return $byLower[strtolower($answer)];
    }

    /**
     * The command listing: banner, blank line, one row per command.
     *
     * Presentation only - the caller supplies the descriptions, so this class
     * stays unaware of how a registry answers. Shared because the kernel prints
     * this listing when invoked with no arguments and an addressable `list`
     * command prints the same thing, and two copies of the layout had to be
     * kept in agreement by hand.
     *
     * @internal Only the tool itself uses it. A command does not.
     *
     * @param array<string, string> $descriptions Command name => description.
     */
    public function commandTable(string $banner, array $descriptions): void
    {
        $rows = [];
        foreach ($descriptions as $name => $description) {
            $rows[] = [$name, $description];
        }

        $this->banner($banner);
        $this->line();
        $this->table(['COMMAND', 'DESCRIPTION'], $rows);
    }

    /**
     * No more questions in this run: each one gives its default. The kernel
     * calls this for --no-interaction.
     *
     * @internal Only the tool itself uses it. A command does not.
     */
    public function disableInteraction(): void
    {
        $this->interactive = false;
    }

    public function error(string $text): void
    {
        fwrite($this->stderr, $this->lineEnds($this->decorate($this->aliased($text), self::COLOR_RED)) . PHP_EOL);
    }

    /**
     * True when the run asks questions: stdin is a terminal, or the
     * constructor said so, and interaction is not disabled.
     *
     * @internal Only the tool itself uses it. A command does not.
     */
    public function isInteractive(): bool
    {
        return $this->interactive;
    }

    public function line(string $text = ''): void
    {
        $this->raw($this->aliased($text));
    }

    /**
     * Shows the items as a numbered list on stderr, then asks for some of
     * them: numbers separated by commas, or an empty answer for none. The
     * result is the keys of the items, each one time, in the order of the
     * list. A run that is not interactive asks nothing and picks nothing.
     *
     * @internal Only the tool itself uses it. A command does not.
     *
     * @param array<string, string> $items Key => description.
     *
     * @return list<string>
     */
    public function pick(string $question, array $items): array
    {
        if (false === $this->interactive || [] === $items) {
            return [];
        }

        $byNumber = array_combine(range(1, count($items)), array_keys($items));

        $this->numbered($items);

        $answer = $this->ask(
            $question,
            '',
            static fn (string $answer): ?string => null === self::picked($answer, $byNumber)
                ? sprintf("'%s' is not a list of numbers from 1 to %d", $answer, count($byNumber))
                : null
        );

        return self::picked($answer, $byNumber) ?? [];
    }

    /**
     * Shows the items as a numbered list on stderr, then asks for one of
     * them: its number or its key. The result is the key. A run that is not
     * interactive cannot answer, so it stops with the error of an empty
     * answer. No items is an error too: no answer is possible.
     *
     * @internal Only the tool itself uses it. A command does not.
     *
     * @param array<string, string> $items Key => description.
     */
    public function select(string $question, array $items): string
    {
        if ([] === $items) {
            throw new Exception('there is nothing to select');
        }

        $keys     = array_keys($items);
        $byAnswer = array_combine(range(1, count($keys)), $keys) + array_combine($keys, $keys);

        if (true === $this->interactive) {
            $this->numbered($items);
        }

        $answer = $this->ask(
            $question,
            '',
            static fn (string $answer): ?string => true === isset($byAnswer[$answer])
                ? null
                : sprintf("'%s' is not a number from 1 to %d, or a name of the list", $answer, count($keys))
        );

        return $byAnswer[$answer];
    }

    public function success(string $text): void
    {
        fwrite($this->stdout, $this->lineEnds($this->decorate($this->aliased($text), self::COLOR_GREEN)) . PHP_EOL);
    }

    /**
     * Shows the values as a numbered list, then asks. A value of the list is
     * that value, also when it is only digits. Then a number from 1 to the
     * count gives that value. Each other answer is the answer, so a value
     * that is not in the list is also allowed. The check runs on the answer
     * as ask() runs it.
     *
     * @internal Only the tool itself uses it. A command does not.
     *
     * @param non-empty-list<string> $values
     */
    public function suggest(string $question, array $values, string $default, ?callable $check = null): string
    {
        if (true === $this->interactive) {
            $this->numbered(array_fill_keys($values, ''));
        }

        $answer = $this->ask($question, $default, $check);

        if (true === in_array($answer, $values, true)) {
            return $answer;
        }

        foreach ($values as $index => $value) {
            if ((string) ($index + 1) === $answer) {
                return $value;
            }
        }

        return $answer;
    }

    /**
     * @param list<string>       $headers
     * @param list<list<string>> $rows
     * @param bool               $withHeaders False aligns the columns without
     *                                        printing the header row - used by
     *                                        usage(), where the columns have no
     *                                        titles.
     */
    public function table(array $headers, array $rows, bool $withHeaders = true): void
    {
        // The alias first: the widths are the widths of the text that shows.
        $table = array_map(
            fn (array $row): array => array_map($this->aliased(...), $row),
            [$headers, ...$rows]
        );

        $widths = [];
        foreach ($table as $row) {
            foreach ($row as $index => $cell) {
                $widths[$index] = max($widths[$index] ?? 0, mb_strlen($cell));
            }
        }

        $printable = true === $withHeaders ? $table : array_slice($table, 1);

        foreach ($printable as $row) {
            $cells = [];
            foreach ($row as $index => $cell) {
                $cells[] = str_pad($cell, $widths[$index]);
            }

            // raw(), not line(): the cells have their alias already.
            $this->raw(rtrim(implode('  ', $cells)));
        }
    }

    /**
     * Renders a command's usage block from its definition. Presentation lives
     * here rather than on Definition so the schema stays a pure data structure.
     *
     * The blocks: the description, the usage line, the help text, the
     * arguments, the options, the examples, then the aliases and the notes. A
     * block with no content does not show.
     *
     * @internal Only the tool itself uses it. A command does not.
     *
     * @param list<string> $aliases The other names of the command.
     * @param list<string> $notes   Lines that the tool adds at the end.
     */
    public function usage(string $tool, Definition $definition, array $aliases = [], array $notes = []): void
    {
        if ('' !== $definition->getDescription()) {
            $this->line($definition->getDescription());
            $this->line();
        }

        $this->line('Usage: ' . self::synopsis($tool, $definition));

        if ('' !== $definition->getHelp()) {
            $this->line();
            $this->line($definition->getHelp());
        }

        $rows = [];
        foreach ($definition->getArguments() as $argument) {
            $rows[] = ['  ' . $argument->name, $argument->description];
        }

        $this->block('Arguments:', $rows);

        $rows = [];
        foreach ($definition->getOptions() as $option) {
            $flag = '  ' . self::flag($option);

            if (null !== $option->short) {
                $flag .= ', -' . $option->short;
            }

            $rows[] = [$flag, self::describe($option)];
        }

        $this->block('Options:', $rows);

        $rows = [];
        foreach ($definition->getExamples() as $example) {
            $rows[] = [
                '  ' . $tool . ' ' . $example->line,
                '' === $example->comment ? '' : '# ' . $example->comment,
            ];
        }

        $this->block('Examples:', $rows);

        if ([] !== $aliases) {
            $notes = ['Aliases: ' . implode(', ', $aliases), ...$notes];
        }

        if ([] !== $notes) {
            $this->line();
            $this->line(implode(PHP_EOL, $notes));
        }
    }

    public function write(string $text): void
    {
        fwrite($this->stdout, $this->lineEnds($this->aliased($text)));
    }

    /**
     * The text with the folder of alias() changed. Text that is not UTF-8
     * stays as it is.
     */
    private function aliased(string $text): string
    {
        if (null === $this->aliasPattern) {
            return $text;
        }

        $to = $this->aliasTo;

        return preg_replace_callback($this->aliasPattern, static fn (): string => $to, $text) ?? $text;
    }

    /**
     * One line from the input stream, without the line end. An empty line
     * gives the default.
     */
    private function answer(string $default): string
    {
        $line = fgets($this->stdin);

        if (false === $line) {
            // The prompt has no line end. The error starts on its own line.
            fwrite($this->stderr, PHP_EOL);

            throw new Exception('no answer; input ended');
        }

        $line = trim($line);

        return '' === $line ? $default : $line;
    }

    /**
     * One titled block of usage(), after an empty line. No rows: no block.
     *
     * @param list<list<string>> $rows
     */
    private function block(string $title, array $rows): void
    {
        if ([] === $rows) {
            return;
        }

        $this->line();
        $this->line($title);
        $this->table(['', ''], $rows, false);
    }

    private function decorate(string $text, string $color): string
    {
        if (false === $this->decorated) {
            return $text;
        }

        return $color . $text . self::COLOR_RESET;
    }

    /**
     * @param resource $stream
     */
    private function detectDecoration($stream): bool
    {
        if (false !== getenv('NO_COLOR')) {
            return false;
        }

        return stream_isatty($stream);
    }

    /**
     * The text with each line end as PHP_EOL, so that one output has one kind
     * of line end on each OS.
     */
    private function lineEnds(string $text): string
    {
        return strtr($text, ["\r\n" => PHP_EOL, "\n" => PHP_EOL]);
    }

    /**
     * The items as numbered rows on stderr, for pick() and select(). The
     * numbers and the keys are padded, so that the descriptions are in one
     * column.
     *
     * @param non-empty-array<string, string> $items
     */
    private function numbered(array $items): void
    {
        $numberWidth = strlen((string) count($items));
        $keyWidth    = max(array_map(strlen(...), array_keys($items)));
        $number      = 0;

        foreach ($items as $key => $description) {
            $number++;
            // A name of digits is an int key.
            $row = '  [' . str_pad((string) $number, $numberWidth, ' ', STR_PAD_LEFT) . '] '
                . str_pad((string) $key, $keyWidth) . '  ' . $description;

            fwrite($this->stderr, $this->lineEnds($this->aliased(rtrim($row))) . PHP_EOL);
        }
    }

    /**
     * One line on stdout. Only the line ends change.
     */
    private function raw(string $text): void
    {
        fwrite($this->stdout, $this->lineEnds($text) . PHP_EOL);
    }
}
