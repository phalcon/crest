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

use function rtrim;

/**
 * The paths of the stubs. This is the only code that makes a stub path, so
 * stub:publish writes exactly where the lookup reads.
 *
 * An entry is a folder and a file of a stubs folder, with no .stub, as in
 * flavors.php (for example shared/model).
 *
 * The roots come as the caller has them. Each builder removes a trailing
 * slash of its root.
 */
final class StubPaths
{
    /**
     * The folder of a project that keeps the copies of its stubs, relative to
     * the root of the project.
     *
     * This constant is private. Callers get a full path from this class, and
     * they do not make the path. If two copies of this folder name are not the
     * same, stub:publish writes a stub to a folder that the lookup does not
     * read, and no error shows.
     */
    private const OVERRIDE_DIRECTORY = 'resources/stubs';

    /**
     * The path of the copy of a stub in a project. stub:publish writes to this
     * path, and the lookup reads it before the stub of the package. The file
     * at this path can be missing.
     */
    public static function overridePath(string $projectRoot, string $entry): string
    {
        return self::packagedPath(rtrim($projectRoot, '/') . '/' . self::OVERRIDE_DIRECTORY, $entry);
    }

    /**
     * The path of a folder of stubs in a package. Use it to find all the stubs
     * of the folder, not one stub.
     */
    public static function packagedDirectory(string $packagedRoot, string $folder): string
    {
        return rtrim($packagedRoot, '/') . '/' . $folder;
    }

    /**
     * A stub's location as shipped in a package.
     */
    public static function packagedPath(string $packagedRoot, string $entry): string
    {
        return rtrim($packagedRoot, '/') . '/' . $entry . '.stub';
    }
}
