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

use Crest\Console\Exceptions\Exception;
use Crest\Console\Parsing\Bound;
use Crest\Contracts\Console\Rules\Rule;
use LogicException;

use function array_slice;
use function count;
use function implode;
use function is_string;
use function sprintf;
use function strcasecmp;

/**
 * A value that must be one of a list. The match ignores the case, and the
 * command gets the value as the list spells it. An empty value that the
 * user gives is not in the list: `--responder=` is an error, not the
 * default.
 *
 * @internal For the console core and the tool that runs it.
 */
final class Choices implements Rule
{
    /**
     * @param list<string> $values
     */
    private function __construct(
        private readonly bool $argument,
        private readonly string $name,
        private readonly array $values,
    ) {
        if ([] === $values) {
            throw new LogicException(sprintf("a Choices rule needs values: '%s'", $name));
        }
    }

    /**
     * @param list<string> $values
     */
    public static function argument(string $name, array $values): self
    {
        return new self(true, $name, $values);
    }

    /**
     * @param list<string> $values
     */
    public static function option(string $name, array $values): self
    {
        return new self(false, $name, $values);
    }

    /**
     * The values as a text: `a`, `a or b`, `a, b or c`.
     *
     * @param list<string> $values
     */
    private static function listed(array $values): string
    {
        $last = $values[count($values) - 1];
        $head = array_slice($values, 0, -1);

        return [] === $head ? $last : implode(', ', $head) . ' or ' . $last;
    }

    public function arguments(): array
    {
        return $this->argument ? [$this->name] : [];
    }

    public function check(Bound $bound): void
    {
        // An option that the user does not give has its default: no check.
        $value   = $this->argument ? $bound->argument($this->name) : $bound->option($this->name);
        $present = $this->argument || $bound->hasOption($this->name);

        if ($present && is_string($value) && null === $this->spell($value)) {
            throw new Exception(
                sprintf("unknown %s '%s'; expected %s", $this->name, $value, self::listed($this->values))
            );
        }
    }

    public function line(): string
    {
        return ($this->argument ? '<' . $this->name . '>' : '--' . $this->name) . ': ' . self::listed($this->values);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function options(): array
    {
        return $this->argument ? [] : [$this->name];
    }

    /**
     * The value as the list spells it, or null when the list does not have
     * it in any case.
     */
    public function spell(string $value): ?string
    {
        foreach ($this->values as $candidate) {
            if (0 === strcasecmp($candidate, $value)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function values(): array
    {
        return $this->values;
    }
}
