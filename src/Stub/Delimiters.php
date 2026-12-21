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

namespace Crest\Stub;

use function str_ends_with;

/**
 * The placeholders of the stub of a file (#85): `[[ name ]]` for a Volt
 * view, because Volt itself uses `{{ }}`, `{% %}` and `{# #}`. Each other
 * file has `{{ name }}`. The view engine owns the form, and the file
 * extension names the engine.
 */
final class Delimiters
{
    /**
     * The file name extension of a Volt view.
     */
    private const VOLT = '.volt';

    /**
     * @return array{string, string}
     */
    public static function of(string $file): array
    {
        return true === str_ends_with($file, self::VOLT) ? ['[[ ', ' ]]'] : ['{{ ', ' }}'];
    }
}
