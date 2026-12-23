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

use Crest\Catalog\StubPaths;

use function basename;
use function glob;
use function is_file;
use function sort;

/**
 * The stubs that the package has, for stub:publish and for the last level
 * of the lookup of Stub. Each call names its flavor: stub:publish asks one
 * object for each flavor.
 */
final class PackagedStubs
{
    public function __construct(private readonly string $packagedRoot)
    {
    }

    /**
     * Every packaged stub of the flavor, name => folder. On the same name, the
     * flavor folder wins. The flavor stubs come first, then the shared stubs,
     * each in byte order of the file name: glob() sorts with the collation of
     * the locale, so its order changes from machine to machine, and sort()
     * does not. The file name, not the name: `action-view.stub` comes before
     * `action.stub`, as stub:publish has always listed them.
     *
     * @return array<string, string>
     */
    public function all(string $flavor): array
    {
        $folders = [];

        foreach (Stub::folders($flavor) as $folder) {
            $paths = glob(StubPaths::packagedDirectory($this->packagedRoot, $folder) . '/*.stub') ?: [];

            sort($paths);

            foreach ($paths as $path) {
                $folders[basename($path, '.stub')] ??= $folder;
            }
        }

        return $folders;
    }

    /**
     * The packaged folder that has the stub: the flavor folder, else the
     * shared folder. Null when neither has it.
     */
    public function folderOf(string $flavor, string $name): ?string
    {
        foreach (Stub::folders($flavor) as $folder) {
            if (true === is_file(StubPaths::packagedPath($this->packagedRoot, $folder . '/' . $name))) {
                return $folder;
            }
        }

        return null;
    }
}
