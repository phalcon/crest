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

namespace Crest\Tests\Unit\Console;

use Crest\Tests\Support\CrestNames;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function dirname;
use function file_get_contents;
use function implode;
use function sprintf;

/**
 * Two boundaries that keep the console core independent of the tool built on
 * it, so that it can move to a package of its own (#15):
 *
 *  - A file of Crest\Console or Crest\Contracts\Console uses only these two
 *    namespaces, and does not name the tool.
 *  - A file of Crest\Console\Parsing or Crest\Contracts\Console\Parsing uses
 *    only these two namespaces: it never reaches back into Crest\Console.
 */
final class IsolationTest extends TestCase
{
    /**
     * The namespaces that a file of the console may use.
     */
    private const CONSOLE = ['Crest\\Console', 'Crest\\Contracts\\Console'];

    /**
     * The text that a file of the console may not have, comments included.
     */
    private const FORBIDDEN_IN_CONSOLE = [
        'Crest\\Command',
        'Crest\\Project',
        'Crest\\ADR',
        'Crest\\Generator',
        'crest',
        'Crest ',
        // Matching is case-sensitive and has to stay that way - every file here
        // declares a `Crest\` namespace. So the shouted form is listed
        // separately: a constant named CREST slipped past the lowercase needle
        // once, and naming a tool from inside this cluster is the one thing
        // these tests exist to prevent.
        'CREST',
    ];

    /**
     * The namespaces that a file of the parser may use.
     */
    private const PARSING = ['Crest\\Console\\Parsing', 'Crest\\Contracts\\Console\\Parsing'];

    /**
     * @return iterable<string, array{string}>
     */
    public static function consoleFiles(): iterable
    {
        yield from self::filesUnder(dirname(__DIR__, 3) . '/src/Console');
        yield from self::filesUnder(dirname(__DIR__, 3) . '/src/Contracts/Console');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function parsingFiles(): iterable
    {
        yield from self::filesUnder(dirname(__DIR__, 3) . '/src/Console/Parsing');
        yield from self::filesUnder(dirname(__DIR__, 3) . '/src/Contracts/Console/Parsing');
    }

    /**
     * @return iterable<string, array{string}>
     */
    private static function filesUnder(string $root): iterable
    {
        // SKIP_DOTS is not optional: without it the iterator descends into '.'
        // and never terminates.
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ('php' !== $file->getExtension()) {
                continue;
            }

            yield $file->getPathname() => [$file->getPathname()];
        }
    }

    /**
     * @dataProvider consoleFiles
     */
    public function testConsoleFileCarriesNoCrestIdentity(string $path): void
    {
        $contents = (string) file_get_contents($path);

        foreach (self::FORBIDDEN_IN_CONSOLE as $needle) {
            $this->assertStringNotContainsString(
                $needle,
                $contents,
                sprintf('%s references "%s"; Crest\Console must stay tool-agnostic', $path, $needle)
            );
        }
    }

    /**
     * An allow list: a name of another namespace, in a `use` line or in the
     * code, fails.
     *
     * @dataProvider consoleFiles
     */
    public function testConsoleFileUsesOnlyTheConsole(string $path): void
    {
        $outside = CrestNames::outside(CrestNames::of($path), self::CONSOLE);

        $this->assertSame(
            [],
            $outside,
            sprintf('%s may use only the console; it uses %s', $path, implode(', ', $outside))
        );
    }

    /**
     * The arrow only ever points application -> parsing. A name of the
     * console that is not under Parsing reverses it.
     *
     * @dataProvider parsingFiles
     */
    public function testParsingFileNeverReachesIntoTheApplicationCluster(string $path): void
    {
        $outside = CrestNames::outside(CrestNames::of($path), self::PARSING);

        $this->assertSame(
            [],
            $outside,
            sprintf('%s may not depend on the application cluster; it uses %s', $path, implode(', ', $outside))
        );
    }
}
