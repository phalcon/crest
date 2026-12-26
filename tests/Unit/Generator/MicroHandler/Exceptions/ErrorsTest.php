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

namespace Crest\Tests\Unit\Generator\MicroHandler\Exceptions;

use Closure;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\Generator\MicroHandler\Exceptions\MicroHandlerThrowable;
use Crest\Generator\MicroHandler\Exceptions\Exception;
use Crest\Generator\MicroHandler\Exceptions\HandlerSuffixTwice;
use Crest\Generator\MicroHandler\Exceptions\HandlerWithoutName;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * The errors of the Micro handler component: each one has its own class.
 */
final class ErrorsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable, class-string, string}>
     */
    public static function errors(): iterable
    {
        yield 'handler suffix twice' => [
            static fn (): Throwable => new HandlerSuffixTwice('Usershandler', 'UsershandlerHandler', 'Handler'),
            Exception::class,
            "'Usershandler' gives UsershandlerHandler, with 'Handler' twice; type the name without 'Handler'",
        ];
        yield 'handler without name' => [
            static fn (): Throwable => new HandlerWithoutName('Handler', 'Handler', 'Handler'),
            Exception::class,
            "'Handler' gives Handler, with no name before 'Handler'; type a name like 'Users'",
        ];
    }

    /**
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function handlerErrors(): iterable
    {
        foreach (self::errors() as $name => [$make]) {
            yield $name => [$make];
        }
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider handlerErrors
     */
    public function testAHandlerErrorIsAMicroHandlerThrowableAndNotAConsoleError(Closure $make): void
    {
        $error = $make();

        $this->assertInstanceOf(MicroHandlerThrowable::class, $error);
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
