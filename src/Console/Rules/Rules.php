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

namespace Crest\Console\Rules;

use Crest\Console\Parsing\Argument;
use Crest\Console\Parsing\Bound;
use Crest\Console\Parsing\Definition;
use Crest\Console\Parsing\Option;
use Crest\Console\Parsing\OptionMode;
use Crest\Contracts\Console\Rules\Rule;
use LogicException;

use function array_filter;
use function array_keys;
use function array_map;
use function array_values;
use function in_array;
use function is_string;
use function sprintf;

use const ARRAY_FILTER_USE_KEY;

/**
 * The rules of one command. The kernel applies them to the bound values
 * before the command starts, and the help shows them.
 *
 * @internal For the console core and the tool that runs it.
 */
final class Rules
{
    /**
     * @var list<Rule>
     */
    private readonly array $rules;

    public function __construct(Rule ...$rules)
    {
        $this->rules = array_values($rules);
    }

    private static function declared(Definition $definition, string $name): Option
    {
        foreach ($definition->getOptions() as $option) {
            if ($option->name === $name) {
                return $option;
            }
        }

        throw new LogicException(sprintf(
            "a rule names the option '--%s', which '%s' does not declare",
            $name,
            $definition->getName()
        ));
    }

    /**
     * @param array<string, mixed> $values
     * @param list<string>         $names
     *
     * @return array<string, mixed>
     */
    private static function spelled(Choices $rule, array $values, array $names): array
    {
        foreach ($names as $name) {
            $value = $values[$name] ?? null;

            if (is_string($value)) {
                $values[$name] = $rule->spell($value) ?? $value;
            }
        }

        return $values;
    }

    /**
     * Checks the rules in the order of the declaration: the first broken
     * rule stops the command. The result has each value of a list as the
     * list spells it.
     */
    public function apply(Definition $definition, Bound $bound): Bound
    {
        $this->verify($definition);

        foreach ($this->rules as $rule) {
            $rule->check($bound);
        }

        $arguments = $bound->getArguments();
        $options   = $bound->getOptions();

        foreach ($this->rules as $rule) {
            if ($rule instanceof Choices) {
                $arguments = self::spelled($rule, $arguments, $rule->arguments());
                $options   = self::spelled($rule, $options, $rule->options());
            }
        }

        return new Bound(
            $arguments,
            $options,
            array_keys(array_filter($options, $bound->hasOption(...), ARRAY_FILTER_USE_KEY))
        );
    }

    /**
     * The allowed values of an argument or an option, or null when no rule
     * gives a list for it. An argument and an option can have one name: the
     * kind comes from the object.
     *
     * @return list<string>|null
     */
    public function choices(Argument | Option $parameter): ?array
    {
        foreach ($this->rules as $rule) {
            $names = $parameter instanceof Argument ? $rule->arguments() : $rule->options();

            if ($rule instanceof Choices && in_array($parameter->name, $names, true)) {
                return $rule->values();
            }
        }

        return null;
    }

    /**
     * The line of each rule, in the order of the declaration.
     *
     * @return list<string>
     */
    public function descriptions(): array
    {
        return array_map(static fn (Rule $rule): string => $rule->line(), $this->rules);
    }

    /**
     * The block that the help shows: a heading, then each rule.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        if ([] === $this->rules) {
            return [];
        }

        return ['Rules:', ...array_map(static fn (string $line): string => '  ' . $line, $this->descriptions())];
    }

    /**
     * Makes sure that each name of a rule is an argument or an option of the
     * definition, of the correct kind. A wrong name is an error in the code
     * of the command, not in the input of the user.
     *
     * @throws LogicException
     */
    public function verify(Definition $definition): void
    {
        $arguments = array_map(static fn (Argument $argument): string => $argument->name, $definition->getArguments());

        foreach ($this->rules as $rule) {
            foreach ($rule->arguments() as $name) {
                if (!in_array($name, $arguments, true)) {
                    throw new LogicException(sprintf(
                        "a rule names the argument '<%s>', which '%s' does not declare",
                        $name,
                        $definition->getName()
                    ));
                }
            }

            foreach ($rule->options() as $name) {
                $option = self::declared($definition, $name);

                if ($rule instanceof Choices && OptionMode::None === $option->mode) {
                    throw new LogicException(sprintf("a Choices rule needs an option with a value: '--%s'", $name));
                }
            }
        }
    }
}
