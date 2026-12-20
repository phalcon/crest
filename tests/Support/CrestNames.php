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

namespace Crest\Tests\Support;

use function file_get_contents;
use function in_array;
use function is_array;
use function ltrim;
use function strcasecmp;
use function stripos;
use function token_get_all;

use const T_COMMENT;
use const T_DOC_COMMENT;
use const T_NAME_FULLY_QUALIFIED;
use const T_NAME_QUALIFIED;
use const T_STRING;
use const T_USE;
use const T_WHITESPACE;

/**
 * Reads the crest names that the code of a PHP file uses. The boundary tests
 * check these names against the namespaces that a file may use.
 */
final class CrestNames
{
    /**
     * Each qualified name in the code of the file that starts with `Crest\`,
     * in any case, without the leading backslash: the `namespace` line, the
     * `use` lines and the names in the code. A `use` of the root namespace
     * (`use Crest\{Paths}`, `use Crest as C`) gives the name `Crest`.
     * Comments and strings do not count.
     *
     * @return list<string>
     */
    public static function of(string $file): array
    {
        $names    = [];
        $previous = null;
        foreach (token_get_all((string) file_get_contents($file)) as $token) {
            if (false === is_array($token)) {
                $previous = $token;
                continue;
            }

            if (true === in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            $name      = ltrim($token[1], '\\');
            $qualified = in_array($token[0], [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)
                && 0 === stripos($name, 'Crest\\');
            $root      = T_USE === $previous && T_STRING === $token[0] && 0 === strcasecmp($name, 'Crest');
            if (true === $qualified || true === $root) {
                $names[] = $name;
            }

            $previous = $token[0];
        }

        return $names;
    }

    /**
     * The names that are in none of the namespaces. A name is in a namespace
     * when it is the namespace, or when it starts with the namespace and a
     * backslash. PHP names are not case-sensitive, and neither is this.
     *
     * @param list<string> $names
     * @param list<string> $namespaces
     *
     * @return list<string>
     */
    public static function outside(array $names, array $namespaces): array
    {
        $outside = [];
        foreach ($names as $name) {
            $inside = false;
            foreach ($namespaces as $namespace) {
                if (0 === strcasecmp($name, $namespace) || 0 === stripos($name, $namespace . '\\')) {
                    $inside = true;
                }
            }

            if (false === $inside) {
                $outside[] = $name;
            }
        }

        return $outside;
    }
}
