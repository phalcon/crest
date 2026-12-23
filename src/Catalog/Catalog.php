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

use Crest\Catalog\Exceptions\FlavorNotListed;
use Crest\Catalog\Exceptions\ListNotFound;
use Crest\Catalog\Exceptions\ListNotValid;

use function array_is_list;
use function array_keys;
use function basename;
use function is_array;
use function is_file;
use function is_string;
use function preg_match;
use function sort;
use function sprintf;

use const SORT_STRING;

/**
 * The stub lists of one packaged stubs folder. The file flavors.php in the
 * folder has one list for each flavor. A list gives each stub that the flavor
 * uses as an entry: the folder and the file in the stubs folder, with no
 * .stub (for example shared/model). The file part is the name of the stub.
 *
 * The folders are only storage. A file that one flavor uses is in the folder
 * of that flavor. A file that two or more flavors use is in shared/.
 *
 * Nothing reads the lists yet. A later change of #187 makes them the source
 * of the stub lookup and of stub:publish.
 */
final class Catalog
{
    /**
     * The file with the lists, in the stubs folder.
     */
    public const FILE = 'flavors.php';

    /**
     * An entry: one folder and one file of the stubs folder. Nothing more, so
     * an entry cannot point out of the folder.
     */
    private const ENTRY = '/^[A-Za-z0-9_-]+\/[A-Za-z0-9_-]+\z/';

    /**
     * The key of a list: the name of a flavor.
     */
    private const FLAVOR = '/^[A-Za-z0-9_-]+\z/';

    /**
     * The lists after the first read: flavor => name => entry.
     *
     * @var array<string, array<string, string>>|null
     */
    private ?array $lists = null;

    public function __construct(private readonly string $packagedRoot)
    {
    }

    /**
     * The flavors that have a list, in byte order.
     *
     * @return list<string>
     */
    public function flavors(): array
    {
        $flavors = array_keys($this->lists());

        sort($flavors, SORT_STRING);

        return $flavors;
    }

    public function list(string $flavor): StubList
    {
        $lists = $this->lists();

        if (false === isset($lists[$flavor])) {
            throw new FlavorNotListed($flavor);
        }

        return new StubList($flavor, $lists[$flavor]);
    }

    /**
     * The entries of one list, name => entry, after the checks of its form.
     *
     * @return array<string, string>
     */
    private function entries(string $file, string $flavor, mixed $entries): array
    {
        if (false === is_array($entries) || false === array_is_list($entries)) {
            throw new ListNotValid($file, sprintf("the list of '%s' must be a list of entries", $flavor));
        }

        $names = [];

        foreach ($entries as $entry) {
            if (false === is_string($entry)) {
                throw new ListNotValid($file, sprintf("the list of '%s' has an entry that is not a string", $flavor));
            }

            if (1 !== preg_match(self::ENTRY, $entry)) {
                throw new ListNotValid(
                    $file,
                    sprintf("the list of '%s' has an entry that is not folder/file: '%s'", $flavor, $entry)
                );
            }

            $name = basename($entry);

            // Two entries with one name: the lookup could pick only one.
            if (true === isset($names[$name])) {
                throw new ListNotValid($file, sprintf("the list of '%s' names '%s' two times", $flavor, $name));
            }

            $names[$name] = $entry;
        }

        return $names;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function lists(): array
    {
        return $this->lists ??= $this->read();
    }

    /**
     * Reads the file and checks its form.
     *
     * @return array<string, array<string, string>>
     */
    private function read(): array
    {
        $file = $this->packagedRoot . '/' . self::FILE;

        if (false === is_file($file)) {
            throw new ListNotFound($file);
        }

        // A static closure: the file runs in its own scope, so it cannot see
        // this object.
        $data = (static fn (string $path): mixed => require $path)($file);

        if (false === is_array($data)) {
            throw new ListNotValid($file, 'the file must return an array');
        }

        $lists = [];

        foreach ($data as $flavor => $entries) {
            if (false === is_string($flavor) || 1 !== preg_match(self::FLAVOR, $flavor)) {
                throw new ListNotValid($file, 'the key of a list must be a flavor name');
            }

            $lists[$flavor] = $this->entries($file, $flavor, $entries);
        }

        return $lists;
    }
}
