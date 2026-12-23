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

namespace Crest\Tests\Unit\Catalog\Exceptions;

use Closure;
use Crest\Catalog\Exceptions\Exception;
use Crest\Catalog\Exceptions\FlavorNotListed;
use Crest\Catalog\Exceptions\ListNotFound;
use Crest\Catalog\Exceptions\ListNotValid;
use Crest\Contracts\Catalog\Exceptions\CatalogThrowable;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Each error of the catalog component has its own class. Each one extends the
 * catalog base, so a catch of CatalogThrowable catches it. It is not a
 * console error.
 */
final class ErrorsTest extends TestCase
{
    /**
     * The errors of errors(), with no parent and no text.
     *
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function catalogErrors(): iterable
    {
        foreach (self::errors() as $name => [$make]) {
            yield $name => [$make];
        }
    }

    /**
     * The test makes each error, not the provider: PHPUnit counts no
     * coverage in a data provider.
     *
     * @return iterable<string, array{Closure(): Throwable, class-string, string}>
     */
    public static function errors(): iterable
    {
        yield 'flavor not listed' => [
            static fn (): Throwable => new FlavorNotListed('cli'),
            Exception::class,
            "no stub list for the flavor 'cli'",
        ];
        yield 'list not found' => [
            static fn (): Throwable => new ListNotFound('/srv/resources/stubs/flavors.php'),
            Exception::class,
            'stub lists not found: /srv/resources/stubs/flavors.php',
        ];
        yield 'list not valid' => [
            static fn (): Throwable => new ListNotValid(
                '/srv/resources/stubs/flavors.php',
                'the file must return an array'
            ),
            Exception::class,
            'stub lists in /srv/resources/stubs/flavors.php are not valid: the file must return an array',
        ];
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider catalogErrors
     */
    public function testACatalogErrorIsACatalogThrowableAndNotAConsoleError(Closure $make): void
    {
        $error = $make();

        $this->assertInstanceOf(CatalogThrowable::class, $error);
        $this->assertNotInstanceOf(ConsoleThrowable::class, $error);
    }

    /**
     * @param Closure(): Throwable $make
     * @param class-string         $parent
     *
     * @dataProvider errors
     */
    public function testEachErrorHasItsParentAndItsText(Closure $make, string $parent, string $message): void
    {
        $error = $make();

        $this->assertInstanceOf($parent, $error);
        $this->assertSame($message, $error->getMessage());
    }
}
