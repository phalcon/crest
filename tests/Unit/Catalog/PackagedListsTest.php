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

namespace Crest\Tests\Unit\Catalog;

use Crest\Catalog\Catalog;
use Crest\Flavor\Flavor;
use Crest\Paths;
use Crest\Stub\Stub;
use PHPUnit\Framework\TestCase;

use function array_diff;
use function array_filter;
use function array_keys;
use function array_map;
use function array_merge;
use function array_values;
use function basename;
use function count;
use function dirname;
use function file_get_contents;
use function glob;
use function is_string;
use function sort;
use function str_starts_with;
use function strstr;

use const SORT_STRING;

/**
 * The stub lists that crest ships, in resources/stubs/flavors.php. A list has
 * each stub that its flavor uses.
 */
final class PackagedListsTest extends TestCase
{
    public function testAFileOfTwoNamesHasANameOfItsOwn(): void
    {
        // In the folder of a flavor, the file is also step 1 of the lookup.
        // With one of its names, a copy that a project keeps under that name
        // would also be the text of the other name.
        $catalog = new Catalog(Paths::stubs());
        $files   = 0;

        foreach ($catalog->flavors() as $flavor) {
            $list = $catalog->list($flavor);

            foreach ($list->entries() as $entry) {
                $names = $list->namesOf($entry);

                if ([basename($entry)] !== $names) {
                    ++$files;

                    $this->assertNotContains(basename($entry), $names, $flavor . ': ' . $entry);
                }
            }
        }

        $this->assertGreaterThan(0, $files);
    }

    public function testAFlavorFileIsOnlyInTheListOfItsFlavor(): void
    {
        foreach ($this->entries() as $flavor => $entries) {
            foreach ($entries as $entry) {
                $folder = (string) strstr($entry, '/', true);

                if ('shared' !== $folder) {
                    $this->assertSame($flavor, $folder, $entry);
                }
            }
        }
    }

    public function testASharedFileIsInTwoOrMoreLists(): void
    {
        $lists = [];

        foreach ($this->entries() as $flavor => $entries) {
            foreach ($entries as $entry) {
                if (true === str_starts_with($entry, 'shared/')) {
                    $lists[$entry][] = $flavor;
                }
            }
        }

        $this->assertNotSame([], $lists);

        foreach ($lists as $entry => $flavors) {
            $this->assertGreaterThanOrEqual(2, count($flavors), $entry);
        }
    }

    public function testEachEntryIsAPackagedFile(): void
    {
        foreach ($this->entries() as $entries) {
            foreach ($entries as $entry) {
                $this->assertFileExists(Paths::stubs() . '/' . $entry . '.stub');
            }
        }
    }

    public function testEachFlavorHasAList(): void
    {
        $flavors = array_map(static fn (Flavor $flavor): string => $flavor->value, Flavor::cases());

        sort($flavors, SORT_STRING);

        $this->assertSame($flavors, (new Catalog(Paths::stubs()))->flavors());
    }

    public function testEachNameHasThePrefixOfItsFile(): void
    {
        // A publish with no name, and the tests that walk the files, read the
        // prefix of the file, not of the name.
        $catalog = new Catalog(Paths::stubs());

        foreach ($catalog->flavors() as $flavor) {
            $list = $catalog->list($flavor);

            foreach ($list->names() as $name) {
                $this->assertSame(
                    $this->prefix($name),
                    $this->prefix(basename((string) $list->entry($name))),
                    $flavor . ': ' . $name
                );
            }
        }
    }

    /**
     * The path from glob() has the separator of the system, so the entry
     * comes from basename() and dirname(), not from a cut on '/'.
     */
    public function testEachPackagedFileIsInAList(): void
    {
        $files = array_map(
            static fn (string $path): string => basename(dirname($path)) . '/' . basename($path, '.stub'),
            glob(Paths::stubs() . '/*/*.stub') ?: []
        );

        $this->assertNotSame([], $files);
        $this->assertSame([], array_values(array_diff($files, array_merge(...array_values($this->entries())))));
    }

    public function testNoTwoPackagedFilesHaveTheSameContent(): void
    {
        // A copy holds the same knowledge as its source, so a change of one
        // must also be made in the other (design section 6).
        $paths  = glob(Paths::stubs() . '/*/*.stub') ?: [];
        $groups = [];

        foreach ($paths as $path) {
            $groups[(string) file_get_contents($path)][] = basename(dirname($path)) . '/' . basename($path, '.stub');
        }

        $this->assertNotSame([], $paths);
        $this->assertSame(
            [],
            array_values(array_filter($groups, static fn (array $files): bool => count($files) > 1))
        );
    }

    public function testTheAdrListHasNoModelStub(): void
    {
        $names = (new Catalog(Paths::stubs()))->list('adr')->names();

        $this->assertSame(
            [],
            array_values(
                array_filter(
                    $names,
                    static fn (string $name): bool => 'model' === $name
                        || 'model-base' === $name
                        || true === str_starts_with($name, 'fragment-model-')
                )
            )
        );
    }

    public function testTheCliListHasNoWebFile(): void
    {
        $names = (new Catalog(Paths::stubs()))->list('cli')->names();

        $this->assertNotContains('project-htrouter', $names);
        $this->assertNotContains('project-index', $names);
    }

    /**
     * The file itself, not the catalog: the catalog gives the names in its
     * own order. The order of an entry is the order of its file: the value
     * of an entry with no key, else the key.
     */
    public function testTheFlavorsAndTheEntriesAreInByteOrder(): void
    {
        // The other tests read the file through the catalog, which checks
        // its form.
        /** @var array<string, array<int|string, list<string>|string>> $lists */
        $lists = require Paths::stubs() . '/' . Catalog::FILE;

        $this->assertSame($this->sorted(array_keys($lists)), array_keys($lists));

        foreach ($lists as $flavor => $entries) {
            $files = [];

            foreach ($entries as $key => $value) {
                if (true === is_string($value)) {
                    $files[] = $value;

                    continue;
                }

                $files[] = (string) $key;

                $this->assertSame($this->sorted($value), $value, (string) $key);
            }

            $this->assertSame($this->sorted($files), $files, $flavor);
        }
    }

    public function testTheMicroListHasTheWebFiles(): void
    {
        // A Micro project serves HTTP, as MVC and ADR (#17). It has no
        // dispatcher: Micro calls each handler by its class.
        $list  = (new Catalog(Paths::stubs()))->list('micro');
        $names = [
            'project-compose-ports',
            'project-dockerfile-command',
            'project-env-port',
            'project-htrouter',
            'project-index',
            'project-readme-run',
        ];

        foreach ($names as $name) {
            $this->assertSame('shared/' . $name, $list->entry($name), $name);
        }

        $this->assertNotContains('project-provider-dispatcher', $list->names());
    }

    /**
     * The entries of each list, flavor => entries.
     *
     * @return array<string, list<string>>
     */
    private function entries(): array
    {
        $catalog = new Catalog(Paths::stubs());
        $entries = [];

        foreach ($catalog->flavors() as $flavor) {
            $list = $catalog->list($flavor);

            $entries[$flavor] = array_map(
                static fn (string $name): string => (string) $list->entry($name),
                $list->names()
            );
        }

        return $entries;
    }

    /**
     * The prefix of a stub name or a file: project-, fragment-, or none.
     */
    private function prefix(string $name): string
    {
        foreach ([Stub::PROJECT_PREFIX, Stub::FRAGMENT_PREFIX] as $prefix) {
            if (true === str_starts_with($name, $prefix)) {
                return $prefix;
            }
        }

        return '';
    }

    /**
     * @param list<string> $values
     *
     * @return list<string>
     */
    private function sorted(array $values): array
    {
        sort($values, SORT_STRING);

        return $values;
    }
}
