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

use Crest\Console\Exceptions\InvalidAnswer;
use Crest\Console\Exceptions\NoAnswer;
use Crest\Console\Exceptions\NothingToSelect;

use function array_combine;
use function array_fill_keys;
use function array_keys;
use function array_map;
use function array_values;
use function count;
use function explode;
use function implode;
use function in_array;
use function ksort;
use function max;
use function range;
use function rtrim;
use function sprintf;
use function str_pad;
use function strlen;
use function strtolower;
use function trim;

use const STR_PAD_LEFT;

/**
 * The questions of a run: one value, one of a list, some of a list, or a
 * suggestion. The questions and the lists go to stderr through the Output.
 * The Output also holds the interactive state, so that --no-interaction
 * applies to each question.
 *
 * @internal Only the tool itself uses it. A command calls Output::ask() and
 *           Output::choice().
 */
final class Prompt
{
    public function __construct(private readonly Output $output)
    {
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

            if (true === $this->output->isInteractive()) {
                $answer = $this->answer(
                    '' === $default ? $question . ': ' : $question . ' [' . $default . ']: ',
                    $default
                );
            }

            $error = null === $check ? null : $check($answer);

            if (null === $error) {
                return $answer;
            }

            if (false === $this->output->isInteractive()) {
                throw new InvalidAnswer($error);
            }

            $this->output->error($error);
        }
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
     * Shows the items as a numbered list on stderr, then asks for some of
     * them: numbers separated by commas, or an empty answer for none. The
     * result is the keys of the items, each one time, in the order of the
     * list. A run that is not interactive asks nothing and picks nothing.
     *
     * @param array<string, string> $items Key => description.
     *
     * @return list<string>
     */
    public function pick(string $question, array $items): array
    {
        if (false === $this->output->isInteractive() || [] === $items) {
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
     * @param array<string, string> $items Key => description.
     */
    public function select(string $question, array $items): string
    {
        if ([] === $items) {
            throw new NothingToSelect();
        }

        $keys     = array_keys($items);
        $byAnswer = array_combine(range(1, count($keys)), $keys) + array_combine($keys, $keys);

        if (true === $this->output->isInteractive()) {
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

    /**
     * Shows the values as a numbered list, then asks. A value of the list is
     * that value, also when it is only digits. Then a number from 1 to the
     * count gives that value. Each other answer is the answer, so a value
     * that is not in the list is also allowed. The check runs on the answer
     * as ask() runs it.
     *
     * @param non-empty-list<string>           $values
     * @param (callable(string): ?string)|null $check
     */
    public function suggest(string $question, array $values, string $default, ?callable $check = null): string
    {
        if (true === $this->output->isInteractive()) {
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
     * The answer to the prompt, without the line end. An empty line gives
     * the default.
     */
    private function answer(string $prompt, string $default): string
    {
        $line = $this->output->read($prompt);

        if (null === $line) {
            throw new NoAnswer();
        }

        $line = trim($line);

        return '' === $line ? $default : $line;
    }

    /**
     * The items as numbered rows on stderr, for pick(), select() and
     * suggest(). The numbers and the keys are padded, so that the
     * descriptions are in one column.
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

            $this->output->note(rtrim($row));
        }
    }
}
