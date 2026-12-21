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

namespace Crest\Tests\Unit\Stub\Exceptions;

use Closure;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\Stub\Exceptions\StubThrowable;
use Crest\Stub\Exceptions\DirectoryNotCreated;
use Crest\Stub\Exceptions\Exception;
use Crest\Stub\Exceptions\FileExists;
use Crest\Stub\Exceptions\FileNotRead;
use Crest\Stub\Exceptions\FileNotWritten;
use Crest\Stub\Exceptions\PlaceholderMissing;
use Crest\Stub\Exceptions\PlaceholderWithoutValue;
use Crest\Stub\Exceptions\StubNotFound;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Each error of the stub component has its own class. Each one extends the
 * stub base, so a catch of StubThrowable catches it. It is not a console
 * error.
 */
final class ErrorsTest extends TestCase
{
    /**
     * The test makes each error, not the provider: PHPUnit counts no
     * coverage in a data provider.
     *
     * @return iterable<string, array{Closure(): Throwable, class-string, string}>
     */
    public static function errors(): iterable
    {
        yield 'stub not found' => [
            static fn (): Throwable => new StubNotFound('adr', 'nope'),
            Exception::class,
            "stub 'adr/nope' not found",
        ];
        yield 'placeholder without value' => [
            static fn (): Throwable => new PlaceholderWithoutValue('/srv/a.stub', '{{ b }}'),
            Exception::class,
            '/srv/a.stub has no value for {{ b }}',
        ];
        yield 'placeholder missing' => [
            static fn (): Throwable => new PlaceholderMissing('/srv/model-base.stub', 'columnMap', 'model-base'),
            Exception::class,
            'the published stub /srv/model-base.stub has no {{ columnMap }}; publish it again with '
            . 'crest stub:publish model-base --force, and make your changes in it again',
        ];
        yield 'placeholder missing with flavor' => [
            static fn (): Throwable => new PlaceholderMissing('/srv/model-base.stub', 'columnMap', 'model-base', 'mvc'),
            Exception::class,
            'the published stub /srv/model-base.stub has no {{ columnMap }}; publish it again with '
            . 'crest stub:publish model-base --flavor=mvc --force, and make your changes in it again',
        ];
        yield 'file exists' => [
            static fn (): Throwable => new FileExists('/srv/a.php'),
            Exception::class,
            '/srv/a.php already exists; pass --force to overwrite',
        ];
        yield 'file not written' => [
            static fn (): Throwable => new FileNotWritten('/srv/a.php'),
            Exception::class,
            'could not write /srv/a.php',
        ];
        yield 'file not read' => [
            static fn (): Throwable => new FileNotRead('/srv/a.php'),
            Exception::class,
            'could not read /srv/a.php',
        ];
        yield 'directory not created' => [
            static fn (): Throwable => new DirectoryNotCreated('/srv/a'),
            Exception::class,
            'could not create /srv/a',
        ];
    }

    /**
     * The errors of errors(), with no parent and no text.
     *
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function stubErrors(): iterable
    {
        foreach (self::errors() as $name => [$make]) {
            yield $name => [$make];
        }
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider stubErrors
     */
    public function testAStubErrorIsAStubThrowableAndNotAConsoleError(Closure $make): void
    {
        $error = $make();

        $this->assertInstanceOf(StubThrowable::class, $error);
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
