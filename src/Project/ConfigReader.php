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
use Crest\Flavor\Flavor;
use Crest\Flavor\Flavors;

use function array_filter;
use function array_keys;
use function is_array;
use function is_string;
use function sprintf;
use function strtolower;
use function trim;

/**
 * One reader for each key of crest.php. A reader checks its key and gives its
 * value, or the default when crest.php does not state the key. The `models`
 * key stays raw (make:model checks it, #53), and Runtime::fromConfig() reads
 * the `runtime` key.
 */
final class ConfigReader
{
    /**
     * @param array<string, mixed> $declared
     */
    public static function bootstrap(array $declared): ?string
    {
        $bootstrap = null;
        if (true === isset($declared['bootstrap']) && true === is_string($declared['bootstrap'])) {
            $bootstrap = $declared['bootstrap'];
        }

        return $bootstrap;
    }

    /**
     * @param array<string, mixed> $declared
     */
    public static function flavor(array $declared): Flavor
    {
        $flavor = Flavors::DEFAULT;
        if (true === isset($declared['flavor']) && true === is_string($declared['flavor'])) {
            $flavor = Flavor::tryFrom($declared['flavor'])
                ?? throw new Exception(sprintf("unknown flavor '%s'", $declared['flavor']));
        }

        return $flavor;
    }

    /**
     * @param array<string, mixed> $declared
     */
    public static function namespace(array $declared): string
    {
        $namespace = 'App';
        if (true === isset($declared['namespace']) && true === is_string($declared['namespace'])) {
            $namespace = trim($declared['namespace'], '\\');
        }

        return $namespace;
    }

    /**
     * @param array<string, mixed> $declared
     *
     * @return array<string, string>
     */
    public static function namespaces(array $declared): array
    {
        $namespaces = [];
        if (true === isset($declared['namespaces']) && true === is_array($declared['namespaces'])) {
            /** @var array<string, string> $namespaces */
            $namespaces = $declared['namespaces'];
        }

        return $namespaces;
    }

    /**
     * The default paths of the flavor, with the stated paths over them.
     *
     * @param array<string, mixed> $declared
     *
     * @return array<string, string>
     */
    public static function paths(array $declared, Flavor $flavor): array
    {
        $paths = Config::defaultPaths($flavor);
        if (true === isset($declared['paths']) && true === is_array($declared['paths'])) {
            /** @var array<string, false|string> $supplied */
            $supplied = $declared['paths'];
            $paths    = [...$paths, ...$supplied];
        }

        // `'views' => false`: an MVC project with no views (#83). The path is
        // not there, as in an ADR project.
        return array_filter($paths, static fn (false | string $path): bool => false !== $path);
    }

    /**
     * The keys that crest.php states, so a reader can tell them from the
     * defaults.
     *
     * @param array<string, mixed> $declared
     *
     * @return list<string>
     */
    public static function stated(array $declared): array
    {
        $stated = [];

        // `namespaces` is deliberately absent: nothing reads its origin yet, and
        // tracking a key no caller asks about is a claim with no way to be wrong.
        foreach (['bootstrap', 'flavor', 'namespace', 'paths', 'runtime', 'templateEngine'] as $key) {
            if (true === isset($declared[$key])) {
                $stated[] = $key;
            }
        }

        if (true === is_array($declared['runtime'] ?? null) && true === isset($declared['runtime']['service'])) {
            $stated[] = 'runtime.service';
        }

        if (true === isset($declared['paths']) && true === is_array($declared['paths'])) {
            // Per key, not just the block: declaring `views` leaves `action` on
            // its default, and calling that one declared would be a lie.
            foreach (array_keys($declared['paths']) as $name) {
                $stated[] = 'paths.' . $name;
            }
        }

        return $stated;
    }

    /**
     * The view engine of an MVC project (#85). No key is phtml.
     *
     * @param array<string, mixed> $declared
     */
    public static function templateEngine(array $declared): string
    {
        $engine = Config::PHTML;
        if (true === isset($declared['templateEngine']) && true === is_string($declared['templateEngine'])) {
            $engine = strtolower($declared['templateEngine']);
        }

        return $engine;
    }
}
