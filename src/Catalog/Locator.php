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

use function is_file;

/**
 * Finds the file of a stub for one flavor. The list of the flavor gives the
 * file. This is the only code that reads the copies of a project.
 *
 * The lookup has three places, in this order:
 *
 * 1. The copy in the project folder of the flavor. Only this flavor reads
 *    this folder, so the copy is always its text: a copy that a team
 *    published with 2.0, a change of a shared stub for one flavor, or a stub
 *    that only the project has (for example a guidance text).
 * 2. The project copy of the file of the list.
 * 3. The file of the list in the package.
 *
 * A name that the list does not have is found only in the first place.
 */
final class Locator
{
    private Catalog $catalog;

    /**
     * The roots go to StubPaths as given. The Catalog reads the lists at the
     * first find(), not here.
     */
    public function __construct(
        private readonly string $packagedRoot,
        private readonly string $flavor,
        private readonly ?string $projectRoot = null
    ) {
        $this->catalog = new Catalog($packagedRoot);
    }

    /**
     * The path of the file that wins. Null when no place has the stub.
     */
    public function find(string $name): ?string
    {
        if (null !== $this->projectRoot) {
            $own = StubPaths::overridePath($this->projectRoot, $this->flavor . '/' . $name);

            if (true === is_file($own)) {
                return $own;
            }
        }

        $entry = $this->catalog->list($this->flavor)->entry($name);

        if (null === $entry) {
            return null;
        }

        if (null !== $this->projectRoot) {
            $copy = StubPaths::overridePath($this->projectRoot, $entry);

            if (true === is_file($copy)) {
                return $copy;
            }
        }

        $packaged = StubPaths::packagedPath($this->packagedRoot, $entry);

        return true === is_file($packaged) ? $packaged : null;
    }
}
