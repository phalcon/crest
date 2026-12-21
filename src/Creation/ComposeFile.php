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

use Crest\Project\Runtime;

use function explode;
use function file_get_contents;
use function in_array;
use function is_file;
use function preg_match;

/**
 * The compose file of a project root, and its services. `crest init` proposes
 * the runtime from it, and make:database reads it (#96).
 */
final class ComposeFile
{
    /**
     * The names that docker compose looks for, in its order.
     */
    private const COMPOSE_FILES = ['compose.yaml', 'compose.yml', 'docker-compose.yaml', 'docker-compose.yml'];

    /**
     * The compose file of the root: the first of the names that docker
     * compose looks for. Null when the root has none.
     */
    public static function of(string $root): ?string
    {
        foreach (self::COMPOSE_FILES as $name) {
            if (true === is_file($root . '/' . $name)) {
                return $root . '/' . $name;
            }
        }

        return null;
    }

    /**
     * Docker when the root has a compose file. The service is `app` when the
     * file has it, else the first service.
     */
    public static function runtime(string $root): Runtime
    {
        $file = self::of($root);

        if (null === $file) {
            return Runtime::host();
        }

        $services = self::services($file);

        if (true === in_array(Runtime::SERVICE, $services, true)) {
            return Runtime::docker();
        }

        return Runtime::docker($services[0] ?? Runtime::SERVICE);
    }

    /**
     * The service names in the top-level `services:` block. A line scan, not
     * a YAML parser: the first key under the block sets the indent, and each
     * key with that indent is a service. A line that starts at the left edge
     * ends the block. A comment can follow `services:`.
     *
     * @return list<string>
     */
    public static function services(string $file): array
    {
        $services = [];
        $inside   = false;
        $indent   = null;

        foreach (explode("\n", (string) file_get_contents($file)) as $line) {
            if (1 === preg_match('/^services:/', $line)) {
                $inside = true;

                continue;
            }

            if (1 === preg_match('/^[^\s#]/', $line)) {
                $inside = false;

                continue;
            }

            if (true === $inside && 1 === preg_match('/^( +)([\w.-]+):/', $line, $match)) {
                $indent ??= $match[1];

                if ($indent === $match[1]) {
                    $services[] = $match[2];
                }
            }
        }

        return $services;
    }
}
