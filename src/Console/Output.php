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

use function array_map;
use function fgets;
use function fwrite;
use function getenv;
use function preg_quote;
use function preg_replace_callback;
use function stream_isatty;
use function strtr;

use const PHP_EOL;
use const STDERR;
use const STDIN;
use const STDOUT;

/**
 * Everything the console writes goes through here, and the answers to its
 * questions come in here. The input stream and the two output streams are
 * injected so the whole kernel is testable against php://memory with no
 * process spawning.
 *
 * A command uses ask(), choice(), error(), line(), success(), table() and
 * write(). The other public methods are for the tool itself. The questions
 * are in Prompt, the help in UsageRenderer, and the layout of a table in
 * TableRenderer.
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
        return (new Prompt($this))->ask($question, $default, $check);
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
        return (new Prompt($this))->choice($question, $options, $default);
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
     * One line on stderr, with no color: for example a row of the list that
     * a question shows.
     *
     * @internal Only the tool itself uses it. A command does not.
     */
    public function note(string $text): void
    {
        fwrite($this->stderr, $this->lineEnds($this->aliased($text)) . PHP_EOL);
    }

    /**
     * Writes the prompt of a question on stderr, with no line end, then reads
     * one line of the input, with its line end. Null when the input ended:
     * then a line end goes to stderr first, so that the next text starts on
     * its own line.
     *
     * @internal Only the tool itself uses it. A command does not.
     */
    public function read(string $prompt): ?string
    {
        fwrite($this->stderr, $this->aliased($prompt));

        $line = fgets($this->stdin);

        if (false === $line) {
            // The prompt has no line end. The error starts on its own line.
            fwrite($this->stderr, PHP_EOL);

            return null;
        }

        return $line;
    }

    public function success(string $text): void
    {
        fwrite($this->stdout, $this->lineEnds($this->decorate($this->aliased($text), self::COLOR_GREEN)) . PHP_EOL);
    }

    /**
     * @param list<string>       $headers
     * @param list<list<string>> $rows
     * @param bool               $withHeaders False aligns the columns without
     *                                        printing the header row - used by
     *                                        UsageRenderer::usage(), where the
     *                                        columns have no titles.
     */
    public function table(array $headers, array $rows, bool $withHeaders = true): void
    {
        // The alias first: the widths are the widths of the text that shows.
        $table = array_map(
            fn (array $row): array => array_map($this->aliased(...), $row),
            [$headers, ...$rows]
        );

        foreach (TableRenderer::lines($table, $withHeaders) as $line) {
            // raw(), not line(): the cells have their alias already.
            $this->raw($line);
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
     * One line on stdout. Only the line ends change.
     */
    private function raw(string $text): void
    {
        fwrite($this->stdout, $this->lineEnds($text) . PHP_EOL);
    }
}
