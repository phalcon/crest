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

namespace Crest\Tests\Unit\Process\Exceptions;

use Closure;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\Process\Exceptions\ProcessThrowable;
use Crest\Process\Exceptions\Exception;
use Crest\Process\Exceptions\NotADirectory;
use Crest\Process\Exceptions\ProgramNotFound;
use Crest\Process\Exceptions\ProgramNotStarted;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Each error of the process component has its own class. Each one extends
 * the process base, so a catch of ProcessThrowable catches it. It is not a
 * console error.
 */
final class ErrorsTest extends TestCase
{
    /**
     * The test makes each error, not the provider: PHPUnit counts no
     * coverage in a data provider, and no other test makes ProgramNotStarted.
     *
     * @return iterable<string, array{Closure(): Throwable, class-string, string}>
     */
    public static function errors(): iterable
    {
        yield 'program not found' => [
            static fn (): Throwable => new ProgramNotFound('docker'),
            Exception::class,
            "'docker' was not found; install it or add it to the PATH",
        ];
        yield 'not a directory' => [
            static fn (): Throwable => new NotADirectory('/srv/missing'),
            Exception::class,
            '/srv/missing is not a directory',
        ];
        yield 'program not started' => [
            static fn (): Throwable => new ProgramNotStarted('docker'),
            Exception::class,
            'could not start docker',
        ];
    }

    /**
     * @return iterable<string, array{Throwable}>
     */
    public static function processErrors(): iterable
    {
        yield 'program not found' => [new ProgramNotFound('docker')];
        yield 'not a directory' => [new NotADirectory('/srv/missing')];
        yield 'program not started' => [new ProgramNotStarted('docker')];
    }

    /**
     * @dataProvider processErrors
     */
    public function testAProcessErrorIsAProcessThrowableAndNotAConsoleError(Throwable $error): void
    {
        $this->assertInstanceOf(ProcessThrowable::class, $error);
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
