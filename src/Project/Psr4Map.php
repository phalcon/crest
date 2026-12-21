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

use Crest\Console\Exceptions\Exception;

use function implode;
use function is_dir;
use function sprintf;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;
use function trim;
use function uksort;

/**
 * The psr-4 rule of composer.json, in both directions: the namespace of a
 * folder and the folder of a namespace.
 */
final class Psr4Map
{
    /**
     * @param string                $root The folder of composer.json
     * @param array<string, string> $map  Each prefix and its folder, as
     *                                    Manifest::psr4() gives them
     */
    public function __construct(
        private readonly string $root,
        private readonly array $map
    ) {
    }

    /**
     * The map of the composer.json in the root.
     */
    public static function of(string $root): self
    {
        return new self($root, Manifest::psr4($root));
    }

    /**
     * The entry that covers a folder: the entry with the longest folder that
     * is the folder or a folder above it, and the first of two equal ones.
     * The prefix has no backslash and the folder no slash at its ends. Null
     * when no entry covers the folder.
     *
     * @return array{string, string}|null
     */
    public function entryOf(string $folder): ?array
    {
        $entry = null;

        foreach ($this->map as $prefix => $target) {
            $target = trim($target, '/');

            if ($folder !== $target && false === str_starts_with($folder, $target . '/')) {
                continue;
            }

            if (null !== $entry && strlen($target) <= strlen($entry[1])) {
                continue;
            }

            $entry = [trim($prefix, '\\'), $target];
        }

        return $entry;
    }

    /**
     * The first entry whose folder exists: its namespace and its folder.
     *
     * @return array{string, string}
     */
    public function first(): array
    {
        $missing = [];

        foreach ($this->map as $prefix => $target) {
            $target = trim($target, '/');

            if (true === is_dir($this->root . '/' . $target)) {
                return [trim($prefix, '\\'), $target];
            }

            $missing[] = "'" . $target . "'";
        }

        if ([] === $missing) {
            throw new Exception(
                'no usable psr-4 autoload entry found in composer.json; add one, e.g. "App\\\\": "app/", '
                . "run 'composer dump-autoload', then run 'crest init'"
            );
        }

        throw new Exception(
            sprintf(
                'no usable psr-4 autoload entry found in composer.json; these psr-4 directories do not exist: %s',
                implode(', ', $missing)
            )
        );
    }

    /**
     * The folder of a namespace, by the longest prefix that covers it: for
     * `App\Api` under `App\ => src/`, `src/Api`. The folder need not exist.
     */
    public function folderOf(string $namespace): string
    {
        $map = $this->map;

        uksort($map, static fn (string $first, string $second): int => strlen($second) <=> strlen($first));

        foreach ($map as $prefix => $target) {
            $prefix = trim($prefix, '\\');
            $target = trim($target, '/');

            if ($namespace === $prefix) {
                return $target;
            }

            if (true === str_starts_with($namespace, $prefix . '\\')) {
                return $target . '/' . str_replace('\\', '/', substr($namespace, strlen($prefix) + 1));
            }
        }

        throw new Exception(sprintf("'%s' is not in the psr-4 map of composer.json", $namespace));
    }

    /**
     * The namespace of a folder: for `src/Action` under `App\ => src/`,
     * `App\Action`. Null when no entry covers the folder. The namespace is
     * not checked.
     */
    public function namespaceOf(string $folder): ?string
    {
        $entry = $this->entryOf($folder);

        if (null === $entry) {
            return null;
        }

        [$prefix, $target] = $entry;

        return trim($prefix . '\\' . str_replace('/', '\\', substr($folder, strlen($target) + 1)), '\\');
    }
}
