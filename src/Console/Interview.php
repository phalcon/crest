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

use Closure;
use Crest\Console\Exceptions\Exception;
use Crest\Console\Parsing\Binder;
use Crest\Console\Parsing\Definition;
use Crest\Console\Parsing\Option;
use Crest\Console\Parsing\OptionMode;
use Crest\Console\Rules\Rules;

use function array_combine;
use function array_filter;
use function array_map;
use function end;
use function explode;
use function implode;
use function is_float;
use function is_int;
use function is_string;
use function sprintf;
use function str_starts_with;
use function strtolower;
use function trim;

/**
 * Asks the questions of one command definition and gives the tokens of its
 * command line, without the command name: first each argument, then one
 * list of the options to change, then a value for each picked option that
 * takes one.
 *
 * The tokens bind to the answers with the same definition: the options come
 * first, and `--` comes before the arguments when an argument starts with
 * `-`, or when the last option is an optional option with no value (the
 * parser gives such an option the next token).
 *
 * A value with a list of choices is asked as one of them. An argument with
 * suggestions shows them first, and also takes another value. When the answers
 * break a rule, the interview shows the text of the rule and asks the
 * options again. The same options two times stop it with that text.
 */
final class Interview
{
    public function __construct(private readonly Output $output)
    {
    }

    /**
     * True when the last option token is an optional option with no value.
     *
     * @param list<string> $options
     */
    private static function open(Definition $definition, array $options): bool
    {
        $last = end($options);
        foreach ($definition->getOptions() as $option) {
            if ('--' . $option->name === $last && OptionMode::Optional === $option->mode) {
                return true;
            }
        }

        return false;
    }

    private static function required(string $answer): ?string
    {
        return '' === $answer ? 'a value is required' : null;
    }

    /**
     * A default that the question can show: a string, an int or a float.
     * Each other default shows nothing.
     */
    private static function text(mixed $value): string
    {
        return true === is_string($value) || true === is_int($value) || true === is_float($value)
            ? (string) $value
            : '';
    }

    /**
     * The tokens of the answers: the options, then the arguments.
     *
     * @param list<string> $options
     * @param list<string> $arguments
     *
     * @return list<string>
     */
    private static function tokens(Definition $definition, array $options, array $arguments): array
    {
        $open = self::open($definition, $options);

        foreach ($arguments as $argument) {
            if (true === $open || true === str_starts_with($argument, '-')) {
                return [...$options, '--', ...$arguments];
            }
        }

        return [...$options, ...$arguments];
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
     * The suggestions give the names to offer for an argument, or null for
     * none.
     *
     * @param (Closure(string): ?non-empty-list<string>)|null $suggestions
     *
     * @return list<string>
     *
     * @throws Exception When the same options break a rule two times.
     */
    public function ask(Definition $definition, Rules $rules, ?Closure $suggestions = null): array
    {
        $arguments = $this->arguments($definition, $rules, $suggestions);
        $last      = null;

        while (true) {
            $options = $this->options($definition, $rules);
            $tokens  = self::tokens($definition, $options, $arguments);

            try {
                $rules->apply($definition, (new Binder($definition))->bind($tokens));

                return $tokens;
            } catch (Exception $exception) {
                if ($options === $last) {
                    throw $exception;
                }

                $this->output->error($exception->getMessage());
                $last = $options;
            }
        }
    }

    /**
     * The arguments are positional: after an optional argument with no
     * answer, the later arguments cannot have a value.
     *
     * @return list<string>
     */
    private function arguments(Definition $definition, Rules $rules, ?Closure $suggestions): array
    {
        $values = [];
        foreach ($definition->getArguments() as $argument) {
            $question = '' === $argument->description
                ? $argument->name
                : $argument->name . ' (' . $argument->description . ')';
            $choices  = $rules->choices($argument);
            /** @var non-empty-list<string>|null $offered */
            $offered  = null === $suggestions ? null : $suggestions($argument->name);

            if (true === $argument->required) {
                $values[] = $this->value($question, '', $choices, $offered, self::required(...));

                continue;
            }

            $default = self::text($argument->default);
            $value   = $this->value($question, $default, $choices, $offered);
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
     * One of the choices as the list spells it, or an empty answer for no
     * value. The case of the answer does not matter.
     *
     * @param list<string> $choices
     */
    private function optionalChoice(string $question, array $choices): string
    {
        $list    = implode(', ', $choices);
        $byLower = array_combine(array_map(strtolower(...), $choices), $choices);
        $answer  = $this->output->ask(
            $question . ' (' . $list . '; Enter for no value)',
            '',
            static fn (string $answer): ?string => '' === $answer || true === isset($byLower[strtolower($answer)])
                ? null
                : sprintf("'%s' is not one of: %s", $answer, $list)
        );

        return $byLower[strtolower($answer)] ?? '';
    }

    /**
     * @return list<string>
     */
    private function options(Definition $definition, Rules $rules): array
    {
        $byFlag = [];
        $items  = [];
        foreach ($definition->getOptions() as $option) {
            $byFlag[UsageRenderer::flag($option)] = $option;
            $items[UsageRenderer::flag($option)]  = UsageRenderer::describe($option);
        }

        $tokens = [];
        foreach ((new Prompt($this->output))->pick('Change any options?', $items) as $flag) {
            $tokens[] = $this->token($byFlag[$flag], $rules->choices($byFlag[$flag]));
        }

        return $tokens;
    }

    /**
     * @param list<string>|null $choices
     */
    private function token(Option $option, ?array $choices): string
    {
        $name = '--' . $option->name;

        if (null !== $choices) {
            return $name . '=' . $this->output->choice($name, $choices, self::text($option->default));
        }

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

    /**
     * One of the choices, a value with the offered names, or a text.
     *
     * @param list<string>|null           $choices
     * @param non-empty-list<string>|null $offered
     */
    private function value(
        string $question,
        string $default,
        ?array $choices,
        ?array $offered,
        ?callable $check = null,
    ): string {
        if (null !== $choices) {
            // Only an optional argument has no check: with no default, it can
            // stay empty.
            return '' === $default && null === $check
                ? $this->optionalChoice($question, $choices)
                : $this->output->choice($question, $choices, $default);
        }

        if (null !== $offered) {
            return (new Prompt($this->output))->suggest($question, $offered, $default, $check);
        }

        return $this->output->ask($question, $default, $check);
    }
}
