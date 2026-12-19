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

use Crest\Console\Parsing\Definition;
use Crest\Console\Parsing\Option;
use Crest\Console\Parsing\OptionMode;

use function array_filter;
use function array_map;
use function explode;
use function implode;
use function is_int;
use function is_string;
use function str_starts_with;
use function trim;

/**
 * Asks the questions of one command definition and gives the tokens of its
 * command line, without the command name: first each argument, then one
 * list of the options to change, then a value for each picked option that
 * takes one.
 *
 * The tokens bind to the answers with the same definition: the options come
 * first, and `--` comes before the arguments when an argument starts with
 * `-`.
 */
final class Interview
{
    public function __construct(private readonly Output $output)
    {
    }

    private static function required(string $answer): ?string
    {
        return '' === $answer ? 'a value is required' : null;
    }

    /**
     * A default that the question can show: a string or an int. Each other
     * default shows nothing.
     */
    private static function text(mixed $value): string
    {
        return true === is_string($value) || true === is_int($value) ? (string) $value : '';
    }

    /**
     * The values of a list answer: split on `,`, trimmed, without the empty
     * ones.
     *
     * @return array<int, string>
     */
    private static function values(string $answer): array
    {
        return array_filter(
            array_map(trim(...), explode(',', $answer)),
            static fn (string $value): bool => '' !== $value
        );
    }

    /**
     * @return list<string>
     */
    public function ask(Definition $definition): array
    {
        $arguments = $this->arguments($definition);
        $options   = $this->options($definition);

        foreach ($arguments as $argument) {
            if (true === str_starts_with($argument, '-')) {
                return [...$options, '--', ...$arguments];
            }
        }

        return [...$options, ...$arguments];
    }

    /**
     * The arguments are positional: after an optional argument with no
     * answer, the later arguments cannot have a value.
     *
     * @return list<string>
     */
    private function arguments(Definition $definition): array
    {
        $values = [];
        foreach ($definition->getArguments() as $argument) {
            $question = '' === $argument->description
                ? $argument->name
                : $argument->name . ' (' . $argument->description . ')';

            if (true === $argument->required) {
                $values[] = $this->output->ask($question, '', self::required(...));

                continue;
            }

            $default = self::text($argument->default);
            $value   = $this->output->ask($question, $default);
            if ($default === $value) {
                break;
            }

            $values[] = $value;
        }

        return $values;
    }

    private function optional(string $name): string
    {
        $value = $this->output->ask($name . ' (Enter for no value)', '');

        return '' === $value ? $name : $name . '=' . $value;
    }

    /**
     * @return list<string>
     */
    private function options(Definition $definition): array
    {
        $byFlag = [];
        $items  = [];
        foreach ($definition->getOptions() as $option) {
            $byFlag[Output::flag($option)] = $option;
            $items[Output::flag($option)]  = Output::describe($option);
        }

        $tokens = [];
        foreach ($this->output->pick('Change any options?', $items) as $flag) {
            $tokens[] = $this->token($byFlag[$flag]);
        }

        return $tokens;
    }

    private function token(Option $option): string
    {
        $name = '--' . $option->name;

        return match ($option->mode) {
            OptionMode::None     => $name,
            OptionMode::Required => $name . '=' . $this->output->ask(
                $name,
                self::text($option->default),
                self::required(...)
            ),
            OptionMode::Optional => $this->optional($name),
            OptionMode::List     => $name . '=' . implode(',', self::values($this->output->ask(
                $name . ' (values separated by commas)',
                '',
                static fn (string $answer): ?string => self::required(implode(',', self::values($answer)))
            ))),
        };
    }
}
