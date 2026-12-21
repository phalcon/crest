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

use Crest\Console\Exceptions\ArgumentAndOptionGiven;
use Crest\Console\Exceptions\ArgumentOrOptionMissing;
use Crest\Console\Parsing\Bound;
use Crest\Contracts\Console\Rules\Rule;

use function sprintf;

/**
 * An argument and an option: the user gives one of them, not both.
 *
 * @internal For the console core and the tool that runs it.
 */
final class OneOf implements Rule
{
    public function __construct(
        private readonly string $argument,
        private readonly string $option,
    ) {
    }

    public function arguments(): array
    {
        return [$this->argument];
    }

    public function check(Bound $bound): void
    {
        $argument = Given::argument($bound, $this->argument);
        $option   = Given::option($bound, $this->option);

        if (!$argument && !$option) {
            throw new ArgumentOrOptionMissing($this->argument, $this->option);
        }

        if ($argument && $option) {
            throw new ArgumentAndOptionGiven($this->argument, $this->option);
        }
    }

    public function line(): string
    {
        return sprintf('<%s> or --%s: one of them', $this->argument, $this->option);
    }

    public function options(): array
    {
        return [$this->option];
    }
}
