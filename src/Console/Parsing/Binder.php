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

namespace Crest\Console\Parsing;

use Crest\Console\Parsing\Exceptions\Exception;

use function array_key_exists;
use function array_keys;
use function array_shift;
use function count;
use function explode;
use function sprintf;
use function str_contains;
use function str_split;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * Reads tokens against the schema of a definition. bind() gives the values
 * of a command, and stops at the first token that the schema does not
 * allow. extract() reads only the options of the schema, and nothing stops
 * it.
 *
 * @internal For the console core and the tool that runs it. A command only
 *           declares its schema.
 */
final class Binder
{
    public function __construct(private readonly Definition $definition)
    {
    }

    /**
     * Binds raw tokens against the schema. The schema is consulted *during*
     * tokenization: without it, `--force GET` would consume `GET` as the value
     * of a flag and lose the positional entirely.
     *
     * @param list<string> $tokens argv minus the script name and command name
     */
    public function bind(array $tokens): Bound
    {
        [$options, $positionals] = $this->read($tokens, false);

        return new Bound(
            $this->resolveArguments($positionals),
            $this->resolveOptions($options),
            array_keys($options)
        );
    }

    /**
     * Reads the options of the schema from tokens that also hold other
     * things: a command name, its arguments and its own options. The rules
     * are the rules of bind(), and nothing throws. A token that the schema
     * does not declare stays in the rest, in order, and so do `--` and each
     * token after it. A declared option without the value that it needs is
     * null. A short cluster with a letter that the schema does not declare
     * stays whole in the rest.
     *
     * @param list<string> $tokens
     */
    public function extract(array $tokens): Extracted
    {
        [$options, $rest] = $this->read($tokens, true);

        return new Extracted($options, $rest);
    }

    /**
     * @param list<string>         $tokens
     * @param array<string, mixed> $options
     *
     * @return bool False when the lenient reader does not know the option.
     */
    private function bindLongOption(string $token, array &$tokens, array &$options, bool $lenient): bool
    {
        $value = null;
        if (true === str_contains($token, '=')) {
            [$token, $value] = explode('=', $token, 2);
        }

        $option = $this->definition->findOption($token);
        if (null === $option) {
            if (true === $lenient) {
                return false;
            }

            throw new Exception(sprintf("unknown option '--%s'", $token));
        }

        $options[$option->name] = $this->valueFor($option, $value, $tokens, true, $lenient);

        return true;
    }

    /**
     * One option token: long (`--name`) or a short cluster (`-abc`).
     *
     * @param list<string>         $tokens
     * @param array<string, mixed> $options
     */
    private function bindOption(string $token, array &$tokens, array &$options, bool $lenient): bool
    {
        if (true === str_starts_with($token, '--')) {
            return $this->bindLongOption(substr($token, 2), $tokens, $options, $lenient);
        }

        return $this->bindShortOptions(substr($token, 1), $tokens, $options, $lenient);
    }

    /**
     * @param list<string>         $tokens
     * @param array<string, mixed> $options
     *
     * @return bool False when the lenient reader does not know a letter.
     */
    private function bindShortOptions(string $cluster, array &$tokens, array &$options, bool $lenient): bool
    {
        $letters = str_split($cluster);
        $last    = count($letters) - 1;

        // The lenient reader takes a cluster whole or not at all. A letter
        // that the schema does not declare belongs to another reader.
        if (true === $lenient && false === $this->declaresAll($letters)) {
            return false;
        }

        foreach ($letters as $index => $letter) {
            $option = $this->definition->findOption($letter);
            if (null === $option) {
                throw new Exception(sprintf("unknown option '-%s'", $letter));
            }

            // Only the final letter in a cluster may consume the next token:
            // in `-fq value`, `value` belongs to `q`, never to `f`.
            $options[$option->name] = $this->valueFor(
                $option,
                null,
                $tokens,
                $index === $last,
                $lenient
            );
        }

        return true;
    }

    /**
     * @param list<string> $letters
     */
    private function declaresAll(array $letters): bool
    {
        foreach ($letters as $letter) {
            if (null === $this->definition->findOption($letter)) {
                return false;
            }
        }

        return true;
    }

    /**
     * One pass over the tokens, for bind() (strict) and extract() (lenient).
     *
     * @param list<string> $tokens
     *
     * @return array{array<string, mixed>, list<string>} The options that the
     *                                                   tokens gave, and the
     *                                                   other tokens.
     */
    private function read(array $tokens, bool $lenient): array
    {
        $options = [];
        $other   = [];

        while ([] !== $tokens) {
            $token = array_shift($tokens);

            if ('--' === $token) {
                // Each token after `--` is a value. bind() drops the marker.
                // extract() keeps it, so that the tokens after it stay values
                // for the next reader.
                return [$options, [...$other, ...(true === $lenient ? ['--'] : []), ...$tokens]];
            }

            $isOption = true === str_starts_with($token, '-') && strlen($token) > 1;

            if (false === $isOption || false === $this->bindOption($token, $tokens, $options, $lenient)) {
                $other[] = $token;
            }
        }

        return [$options, $other];
    }

    /**
     * @param list<string> $positionals
     *
     * @return array<string, mixed>
     */
    private function resolveArguments(array $positionals): array
    {
        $arguments = $this->definition->getArguments();
        $resolved  = [];

        foreach ($arguments as $index => $argument) {
            if (true === array_key_exists($index, $positionals)) {
                $resolved[$argument->name] = $positionals[$index];

                continue;
            }

            if (true === $argument->required) {
                throw new Exception(sprintf("missing required argument '%s'", $argument->name));
            }

            $resolved[$argument->name] = $argument->default;
        }

        $extra = count($positionals) - count($arguments);
        if ($extra > 0) {
            throw new Exception(
                sprintf("unexpected argument '%s'", $positionals[count($arguments)])
            );
        }

        return $resolved;
    }

    /**
     * @param array<string, mixed> $supplied
     *
     * @return array<string, mixed>
     */
    private function resolveOptions(array $supplied): array
    {
        $resolved = [];

        foreach ($this->definition->getOptions() as $option) {
            $resolved[$option->name] = $supplied[$option->name]
                ?? ($option->mode === OptionMode::None ? false : $option->default);
        }

        return $resolved;
    }

    /**
     * @param list<string> $tokens     Remaining tokens, shifted in place when
     *                                 this option takes the next one as its
     *                                 value.
     * @param bool         $mayConsume False for a non-final letter in a short
     *                                 cluster, which can never own the next
     *                                 token.
     * @param bool         $lenient    True for extract(): nothing throws, and
     *                                 a missing value is null.
     */
    private function valueFor(
        Option $option,
        ?string $attached,
        array &$tokens,
        bool $mayConsume,
        bool $lenient,
    ): mixed {
        if ($option->mode === OptionMode::None) {
            if (null !== $attached && false === $lenient) {
                throw new Exception(sprintf("option '--%s' takes no value", $option->name));
            }

            return true;
        }

        $value = $attached;

        if (null === $value && true === $mayConsume && [] !== $tokens) {
            $next = $tokens[0];

            if ('--' !== $next && false === str_starts_with($next, '-')) {
                $value = array_shift($tokens);
            }
        }

        if (null === $value) {
            if ($option->mode === OptionMode::Optional) {
                return $option->default;
            }

            if (true === $lenient) {
                return null;
            }

            throw new Exception(sprintf("option '--%s' requires a value", $option->name));
        }

        if ($option->mode === OptionMode::List) {
            return explode(',', $value);
        }

        return $value;
    }
}
