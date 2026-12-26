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

namespace Crest\Tests\Unit;

use Crest\Tests\Support\CrestNames;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function dirname;
use function implode;
use function sort;
use function sprintf;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;

use const DIRECTORY_SEPARATOR;

/**
 * The map of the components of crest 2.0: what each component may use. The
 * console has its own test (Console\IsolationTest).
 */
final class DependencyTest extends TestCase
{
    /**
     * A component, and the crest namespaces that it may use besides its own.
     * A component may also use its own contracts, the contracts of each
     * namespace of its row, and Crest\Contracts\CrestThrowable. Each PR of
     * 2.0 adds the row of its component.
     *
     * @var array<string, list<string>>
     */
    private const RULES = [
        'Crest\\Attribute' => [],
        'Crest\\Catalog'   => [],
        'Crest\\Creation'  => [
            'Crest\\Console',
            'Crest\\Database',
            'Crest\\Flavor',
            'Crest\\Generator\\Controller',
            'Crest\\Identity',
            'Crest\\Paths',
            'Crest\\Process',
            'Crest\\Project',
            'Crest\\Stub',
        ],
        'Crest\\Database'              => ['Crest\\Flavor', 'Crest\\Project'],
        'Crest\\Flavor'                => [],
        'Crest\\Generator\\Action'     => ['Crest\\Database', 'Crest\\Paths', 'Crest\\Project', 'Crest\\Stub'],
        'Crest\\Generator\\Controller' => [
            'Crest\\Database',
            'Crest\\Generator\\Handler',
            'Crest\\Project',
            'Crest\\Stub',
        ],
        'Crest\\Generator\\Handler'      => [],
        'Crest\\Generator\\MicroHandler' => ['Crest\\Generator\\Handler'],
        'Crest\\Generator\\Model'        => ['Crest\\Attribute', 'Crest\\Database', 'Crest\\Project', 'Crest\\Stub'],
        'Crest\\Generator\\Scaffold'     => [
            'Crest\\Database',
            'Crest\\Generator\\Controller',
            'Crest\\Generator\\Model',
            'Crest\\Project',
            'Crest\\Stub',
        ],
        'Crest\\Generator\\Task'       => ['Crest\\Generator\\Handler'],
        'Crest\\HandOff'               => ['Crest\\Console', 'Crest\\Identity', 'Crest\\Process', 'Crest\\Project'],
        'Crest\\Identity'              => [],
        'Crest\\Process'               => [],
        'Crest\\Project'               => ['Crest\\Flavor', 'Crest\\Identity', 'Crest\\Process'],
        'Crest\\Stub'                  => ['Crest\\Catalog', 'Crest\\Paths'],
    ];

    /**
     * @return iterable<string, array{string, list<string>, string}>
     */
    public static function files(): iterable
    {
        foreach (self::RULES as $component => $namespaces) {
            $folder = dirname(__DIR__, 2) . '/src/' . str_replace('\\', '/', substr($component, strlen('Crest\\')));

            // SKIP_DOTS is not optional: without it the iterator descends
            // into '.' and never terminates.
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)
            );

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if ('php' !== $file->getExtension()) {
                    continue;
                }

                yield $file->getPathname() => [$component, $namespaces, $file->getPathname()];
            }
        }
    }

    /**
     * The contracts of a namespace: Crest\X becomes Crest\Contracts\X.
     */
    private static function contracts(string $namespace): string
    {
        return 'Crest\\Contracts\\' . substr($namespace, strlen('Crest\\'));
    }

    /**
     * @param list<string> $namespaces The row of the component in RULES.
     *
     * @dataProvider files
     */
    public function testAComponentUsesOnlyWhatTheMapAllows(string $component, array $namespaces, string $path): void
    {
        $allowed = [$component, self::contracts($component), 'Crest\\Contracts\\CrestThrowable'];
        foreach ($namespaces as $namespace) {
            $allowed[] = $namespace;
            $allowed[] = self::contracts($namespace);
        }

        $outside = CrestNames::outside(CrestNames::of($path), $allowed);

        $this->assertSame(
            [],
            $outside,
            sprintf('%s uses what the map of %s does not allow: %s', $path, $component, implode(', ', $outside))
        );
    }

    /**
     * The console error is for the console. Each other component has its own
     * errors (design 6.3), so no file outside the console names it.
     */
    public function testOnlyTheConsoleUsesTheConsoleError(): void
    {
        $src   = dirname(__DIR__, 2) . '/src/';
        $users = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            $path  = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($src)));
            $names = CrestNames::of($file->getPathname());

            if (
                'php' === $file->getExtension()
                && false === str_starts_with($path, 'Console/')
                && false === str_starts_with($path, 'Contracts/Console/')
                && $names !== CrestNames::outside($names, ['Crest\\Console\\Exceptions'])
            ) {
                $users[] = $path;
            }
        }

        sort($users);

        $this->assertSame([], $users);
    }
}
