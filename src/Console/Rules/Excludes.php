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
 * Two options that the user cannot give together.
 *
 * @internal For the console core and the tool that runs it.
 */
final class Excludes implements Rule
{
    public function __construct(
        private readonly string $first,
        private readonly string $second,
    ) {
    }

    public function arguments(): array
    {
        return [];
    }

    public function check(Bound $bound): void
    {
        if (Given::option($bound, $this->first) && Given::option($bound, $this->second)) {
            throw new Exception(sprintf('pass --%s or --%s, not both', $this->first, $this->second));
        }
    }

    public function line(): string
    {
        return sprintf('--%s, --%s: not both', $this->first, $this->second);
    }

    public function options(): array
    {
        return [$this->first, $this->second];
    }
}
