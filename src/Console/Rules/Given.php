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

use Crest\Console\Parsing\Bound;

/**
 * Decides when the user gave a value. An empty value counts as not given,
 * so `--stub=` is the same as no `--stub`. A flag counts when it is set.
 *
 * @internal For the console core and the tool that runs it.
 */
final class Given
{
    public static function argument(Bound $bound, string $name): bool
    {
        $value = $bound->argument($name);

        return null !== $value && '' !== $value;
    }

    public static function option(Bound $bound, string $name): bool
    {
        $value = $bound->option($name);

        return $bound->hasOption($name) && '' !== $value && [] !== $value;
    }
}
