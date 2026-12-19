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

use function sprintf;

/**
 * An option that the user can give only with another option.
 *
 * @internal For the console core and the tool that runs it.
 */
final class Needs implements Rule
{
    public function __construct(
        private readonly string $option,
        private readonly string $needed,
    ) {
    }

    public function arguments(): array
    {
        return [];
    }

    public function check(Bound $bound): void
    {
        if (Given::option($bound, $this->option) && !Given::option($bound, $this->needed)) {
            throw new Exception(sprintf('--%s is only for --%s', $this->option, $this->needed));
        }
    }

    public function line(): string
    {
        return sprintf('--%s: only with --%s', $this->option, $this->needed);
    }

    public function options(): array
    {
        return [$this->option, $this->needed];
    }
}
