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

namespace Crest\Tests\Unit\HandOff\Exceptions;

use Closure;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\HandOff\Exceptions\HandOffThrowable;
use Crest\HandOff\Exceptions\DockerNeedsRelativeDirs;
use Crest\HandOff\Exceptions\Exception;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * The errors of the hand-off: each one has its own class, with the text of
 * 1.x.
 */
final class ErrorsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable, class-string, string}>
     */
    public static function errors(): iterable
    {
        yield 'docker needs relative dirs' => [
            static fn (): Throwable => new DockerNeedsRelativeDirs(),
            Exception::class,
            'the docker runtime needs a relative vendor-dir and bin-dir in composer.json',
        ];
    }

    /**
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function handOffErrors(): iterable
    {
        foreach (self::errors() as $name => [$make]) {
            yield $name => [$make];
        }
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider handOffErrors
     */
    public function testAHandOffErrorIsAHandOffThrowableAndNotAConsoleError(Closure $make): void
    {
        $error = $make();

        $this->assertInstanceOf(HandOffThrowable::class, $error);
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
