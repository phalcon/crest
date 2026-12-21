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

namespace Crest\Console;

use Composer\Autoload\ClassLoader;
use Crest\Console\Command\Command;
use ReflectionClass;

use function array_keys;
use function file_get_contents;
use function is_array;
use function is_file;
use function is_string;
use function is_subclass_of;
use function json_decode;
use function method_exists;

/**
 * Finds the commands that installed packages and the root project
 * contribute through `extra.<key>.commands` in their composer.json. Reads
 * each vendor folder that has a registered composer class loader.
 *
 * @internal The registry calls it. A command does not.
 */
final class Discovery
{
    /**
     * Each contributed name and its class, in the order of the scan: the
     * packages of each vendor folder, then its root project. A later entry
     * for a name replaces the class and keeps the place of the name.
     * Anything malformed is skipped rather than rejected - a broken
     * contributor must not stop the scan. A class that is not a Command,
     * cannot be instantiated, or has a constructor that needs an argument is
     * skipped. A name in $seeded is skipped before its class is loaded: the
     * registry keeps its own command for it.
     *
     * @param array<string, string> $seeded The names that the registry has.
     *
     * @return array<string, class-string<Command>>
     */
    public static function commands(string $key, array $seeded): array
    {
        // Composer 1 and early 2.0 releases do not have the method.
        // InstalledVersions does the same check.
        if (false === method_exists(ClassLoader::class, 'getRegisteredLoaders')) {
            return []; // @codeCoverageIgnore
        }

        $commands = [];

        foreach (array_keys(ClassLoader::getRegisteredLoaders()) as $vendor) {
            foreach (self::extras($vendor) as $extra) {
                $commands = [...$commands, ...self::contributed($extra[$key] ?? null, $seeded)];
            }
        }

        return $commands;
    }

    /**
     * What one package contributes under the discovery key.
     *
     * @param mixed                 $extra  The package's `extra.<key>` value,
     *                                      whatever it holds.
     * @param array<string, string> $seeded The names to skip.
     *
     * @return array<string, class-string<Command>>
     */
    private static function contributed(mixed $extra, array $seeded): array
    {
        if (false === is_array($extra)) {
            return [];
        }

        $commands = $extra['commands'] ?? null;

        if (false === is_array($commands)) {
            return [];
        }

        $contributed = [];
        foreach ($commands as $name => $class) {
            if (false === is_string($name) || false === is_string($class)) {
                continue;
            }

            if (true === isset($seeded[$name]) || false === self::creatable($class)) {
                continue;
            }

            /** @var class-string<Command> $class */
            $contributed[$name] = $class;
        }

        return $contributed;
    }

    /**
     * True when `new $class()` can create the class: it is a Command, it can be
     * instantiated (it is not abstract or an interface, and its constructor is
     * public), and its constructor needs no argument.
     */
    private static function creatable(string $class): bool
    {
        if (false === is_subclass_of($class, Command::class)) {
            return false;
        }

        $reflection  = new ReflectionClass($class);
        $constructor = $reflection->getConstructor();

        return true === $reflection->isInstantiable()
            && (null === $constructor || 0 === $constructor->getNumberOfRequiredParameters());
    }

    /**
     * The array under a key of $data, or an empty array when $data or the
     * value is not an array.
     *
     * @return array<mixed>
     */
    private static function entry(mixed $data, string $key): array
    {
        $value = true === is_array($data) ? $data[$key] ?? null : null;

        return true === is_array($value) ? $value : [];
    }

    /**
     * The `extra` block of each package in a vendor folder, then the one of
     * the root project. Composer keeps the blocks of the packages in
     * `composer/installed.json` and the one of the root in the root
     * composer.json. `composer/installed.php`, which InstalledVersions reads,
     * has no `extra`; it gives the path of the root.
     *
     * @return list<array<mixed>>
     */
    private static function extras(string $vendor): array
    {
        $extras = [];

        foreach (self::entry(self::json($vendor . '/composer/installed.json'), 'packages') as $package) {
            $extras[] = self::entry($package, 'extra');
        }

        $installed = $vendor . '/composer/installed.php';
        $root      = true === is_file($installed) ? self::entry(require $installed, 'root') : [];
        $path      = $root['install_path'] ?? null;

        if (true === is_string($path)) {
            $extras[] = self::entry(self::json($path . '/composer.json'), 'extra');
        }

        return $extras;
    }

    /**
     * The decoded JSON of a file, or null when the file does not exist, cannot be
     * read, or does not hold valid JSON.
     */
    private static function json(string $file): mixed
    {
        $content = true === is_file($file) ? file_get_contents($file) : null;

        return true === is_string($content) ? json_decode($content, true) : null;
    }
}
