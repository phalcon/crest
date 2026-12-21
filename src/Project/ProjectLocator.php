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

namespace Crest\Project;

use Crest\Process\Exceptions\NotADirectory;
use Crest\Project\Exceptions\ConfigFileNotFound;
use Crest\Project\Exceptions\ConfigNotFound;

use function dirname;
use function getcwd;
use function is_dir;
use function is_file;
use function realpath;

/**
 * The root rule: the given crest.php, else the nearest one on a walk up from a
 * starting directory, so crest works from anywhere inside a project.
 */
final class ProjectLocator
{
    public const FILENAME = 'crest.php';

    private const MANIFEST = 'composer.json';

    /**
     * The crest.php of the selector: the given config file, else the nearest
     * crest.php on the walk up from the directory, or from the working
     * directory. Null when there is none. An empty value reads as absent.
     * The walk starts at start(), so a relative or missing directory cannot
     * lead to another project.
     */
    public static function file(ProjectSelector $selector): ?string
    {
        $configFile = $selector->configFile;

        if (null !== $configFile && '' !== $configFile) {
            if (false === is_file($configFile)) {
                throw new ConfigFileNotFound($configFile);
            }

            return $configFile;
        }

        return self::locate(self::start($selector->directory));
    }

    /**
     * The nearest crest.php.
     */
    public static function locate(string $from): ?string
    {
        return self::nearest($from, self::FILENAME);
    }

    /**
     * The project root: the nearest directory with a composer.json. The
     * vendor/ directory of the project is next to that file.
     */
    public static function project(string $from): ?string
    {
        $manifest = self::nearest($from, self::MANIFEST);

        return null === $manifest ? null : dirname($manifest);
    }

    /**
     * The crest.php of the selector. No crest.php stops the command with the
     * crest init hint.
     */
    public static function required(ProjectSelector $selector): string
    {
        return self::file($selector) ?? throw new ConfigNotFound();
    }

    /**
     * Where a walk up starts: the directory as an absolute path, or the
     * working directory when it is null or empty. A relative directory is
     * resolved from the working directory first: a walk from `..` as a
     * string would come to `.`, the working directory. A directory that does
     * not exist is an error, not a walk from its parent.
     */
    public static function start(?string $directory): string
    {
        if (null === $directory || '' === $directory) {
            return (string) getcwd();
        }

        $real = realpath($directory);

        if (false === $real || false === is_dir($real)) {
            throw new NotADirectory($directory);
        }

        return $real;
    }

    private static function nearest(string $from, string $name): ?string
    {
        $current = $from;

        while (true) {
            $candidate = $current . '/' . $name;

            if (true === is_file($candidate)) {
                return $candidate;
            }

            $parent = dirname($current);

            if ($parent === $current) {
                return null;
            }

            $current = $parent;
        }
    }
}
