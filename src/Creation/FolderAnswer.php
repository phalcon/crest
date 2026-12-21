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

namespace Crest\Creation;

use Crest\Contracts\Project\Exceptions\ProjectThrowable;
use Crest\Creation\Exceptions\FolderNamespaceNotUsable;
use Crest\Creation\Exceptions\FolderNotRelative;
use Crest\Creation\Exceptions\FolderOutsidePsr4;
use Crest\Project\ClassName;
use Crest\Project\Config;
use Crest\Project\Psr4Map;

use function array_intersect;
use function explode;
use function in_array;
use function rtrim;
use function str_starts_with;
use function substr;

/**
 * The check of an answer to the folder question of a path key (Questions).
 */
final class FolderAnswer
{
    /**
     * The folder of the answer, relative to the root. init writes no
     * `namespaces` key, so the answer for a class folder must be in a psr-4
     * folder, and the namespace that it gives must be usable: the first
     * make:* writes classes with it. An absolute or an empty folder is not in
     * a psr-4 folder. A folder with no classes (Config::NO_CLASS_PATHS,
     * `views`) must only be a relative folder in the project, with a name in
     * each part. A leading `./` is removed.
     *
     * For `views`, the answer `none` gives false: an MVC project with no views
     * (#83).
     */
    public static function check(string $root, string $key, string $default, string $answer): false | string
    {
        if ('views' === $key && TemplateEngines::NONE === $answer) {
            return false;
        }

        $folder = rtrim($answer, '/');
        $folder = true === str_starts_with($folder, './') ? substr($folder, 2) : $folder;
        $parts  = explode('/', $folder);
        $up     = true === in_array('..', $parts, true);

        // A folder with no classes needs no psr-4 folder and no namespace.
        // Each part must be a name: an empty part is an empty answer, an
        // absolute folder or `//`.
        if (true === in_array($key, Config::NO_CLASS_PATHS, true)) {
            if ([] !== array_intersect($parts, ['', '.', '..'])) {
                throw new FolderNotRelative($answer, $default);
            }

            return $folder;
        }

        $namespace = true === $up ? null : Psr4Map::of($root)->namespaceOf($folder);

        if (null === $namespace) {
            throw new FolderOutsidePsr4($answer, $default);
        }

        try {
            ClassName::namespace($namespace);
        } catch (ProjectThrowable) {
            throw new FolderNamespaceNotUsable($answer, $namespace, $default);
        }

        return $folder;
    }
}
