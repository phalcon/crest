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
use Crest\Stub\PackagedStubs;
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
use function glob;
use function sort;
use function str_starts_with;
use function strstr;

use const SORT_STRING;

/**
 * The stub lists that crest ships, in resources/stubs/flavors.php. A list has
 * each stub that its flavor uses, and the file of each stub is the file that
 * the lookup of today gives.
 */
final class PackagedListsTest extends TestCase
{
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

    /**
     * Before the lookup moves to the lists (#187), they must give the files
     * that it gives today: the flavor folder, else the shared folder.
     */
    public function testEachEntryIsTheFileOfTodaysLookup(): void
    {
        $catalog  = new Catalog(Paths::stubs());
        $packaged = new PackagedStubs(Paths::stubs());

        foreach ($catalog->flavors() as $flavor) {
            $list = $catalog->list($flavor);

            foreach ($list->names() as $name) {
                $this->assertSame(
                    $packaged->folderOf($flavor, $name) . '/' . $name,
                    $list->entry($name),
                    $flavor . ': ' . $name
                );
            }
        }
    }

    public function testEachFlavorHasAList(): void
    {
        $flavors = array_map(static fn (Flavor $flavor): string => $flavor->value, Flavor::cases());

        sort($flavors, SORT_STRING);

        $this->assertSame($flavors, (new Catalog(Paths::stubs()))->flavors());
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

    /**
     * The other way: each stub that the lookup of today gives the flavor is in
     * its list, but the stubs that the design takes out of the flavor (#187):
     * the model stubs of ADR and the web files of CLI.
     */
    public function testEachStubOfTodaysLookupIsInTheListOrTakenOut(): void
    {
        $catalog  = new Catalog(Paths::stubs());
        $packaged = new PackagedStubs(Paths::stubs());
        $takenOut = [
            'adr' => [
                'fragment-model-belongs-to',
                'fragment-model-column-map',
                'fragment-model-get-set',
                'fragment-model-has-many',
                'fragment-model-property',
                'fragment-model-schema',
                'model',
                'model-base',
            ],
            'cli' => ['project-htrouter', 'project-index'],
            'mvc' => [],
        ];

        foreach ($takenOut as $flavor => $names) {
            $missing = array_values(
                array_diff(array_keys($packaged->all($flavor)), $catalog->list($flavor)->names())
            );

            $this->assertSame($names, $this->sorted($missing), $flavor);
        }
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
     * own order.
     */
    public function testTheFlavorsAndTheEntriesAreInByteOrder(): void
    {
        // The other tests read the file through the catalog, which checks
        // its form.
        /** @var array<string, list<string>> $lists */
        $lists = require Paths::stubs() . '/' . Catalog::FILE;

        $this->assertSame($this->sorted(array_keys($lists)), array_keys($lists));

        foreach ($lists as $flavor => $entries) {
            $this->assertSame($this->sorted($entries), $entries, $flavor);
        }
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
