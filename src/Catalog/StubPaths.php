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
     * Where a project keeps the stubs it has taken over, relative to its root.
     *
     * Private: callers ask for a path rather than assembling one, so the layout
     * lives here alone. Two copies of the convention that drifted would put
     * published stubs somewhere resolution never looks - silent, and maddening
     * to diagnose.
     */
    private const OVERRIDE_DIRECTORY = 'resources/stubs';

    /**
     * Where a project's own copy of a stub lives - the path stub:publish writes
     * and the lookup prefers. Returned whether or not it exists.
     */
    public static function overridePath(string $projectRoot, string $entry): string
    {
        return self::packagedPath(rtrim($projectRoot, '/') . '/' . self::OVERRIDE_DIRECTORY, $entry);
    }

    /**
     * A folder of a package. The whole-folder answer, for callers that
     * enumerate rather than name one stub.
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
