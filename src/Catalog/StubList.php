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

namespace Crest\Catalog;

use function array_keys;
use function array_map;
use function array_unique;
use function array_values;
use function sort;
use function strval;

use const SORT_STRING;

/**
 * The stub list of one flavor: each stub name that the flavor uses, and the
 * file of the name in the stubs folder (for example shared/model).
 */
final class StubList
{
    /**
     * PHP makes a name of digits an int key, so the names come back as
     * strings with strval().
     *
     * @param array<int|string, string> $entries name => entry
     */
    public function __construct(
        private readonly string $flavor,
        private readonly array $entries
    ) {
    }

    /**
     * The entries of the list, in the order of flavors.php: the files that
     * the flavor uses. A file that two names share is in the result one time.
     *
     * @return list<string>
     */
    public function entries(): array
    {
        return array_values(array_unique($this->entries));
    }

    /**
     * The entry of the name: the folder and the file, with no .stub. Null
     * when the list does not have the name.
     */
    public function entry(string $name): ?string
    {
        return $this->entries[$name] ?? null;
    }

    public function flavor(): string
    {
        return $this->flavor;
    }

    /**
     * The names of the list, in byte order. sort() with SORT_STRING does not
     * use the locale, so the order is the same on each machine. PHP makes a
     * key of digits an int, so each name becomes a string again.
     *
     * @return list<string>
     */
    public function names(): array
    {
        $names = array_map(strval(...), array_keys($this->entries));

        sort($names, SORT_STRING);

        return $names;
    }

    /**
     * The names whose file is the entry, in byte order. Usually one name,
     * two when two names share the file. Empty when no name has the entry.
     *
     * @return list<string>
     */
    public function namesOf(string $entry): array
    {
        $names = array_map(strval(...), array_keys($this->entries, $entry, true));

        sort($names, SORT_STRING);

        return $names;
    }
}
