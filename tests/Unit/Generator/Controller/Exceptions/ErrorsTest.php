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

namespace Crest\Tests\Unit\Generator\Controller\Exceptions;

use Closure;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\Generator\Controller\Exceptions\ControllerThrowable;
use Crest\Generator\Controller\Exceptions\ControllerNotRoutable;
use Crest\Generator\Controller\Exceptions\ControllerSuffixTwice;
use Crest\Generator\Controller\Exceptions\Exception;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * The errors of the controller component: each one has its own class, with
 * the text of 1.x.
 */
final class ErrorsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function controllerErrors(): iterable
    {
        foreach (self::errors() as $name => [$make]) {
            yield $name => [$make];
        }
    }

    /**
     * @return iterable<string, array{Closure(): Throwable, class-string, string}>
     */
    public static function errors(): iterable
    {
        yield 'controller not routable' => [
            static fn (): Throwable => new ControllerNotRoutable('Users_list', 'Users_listController'),
            Exception::class,
            "'Users_list' gives Users_listController, which the dispatcher cannot find from a URL; "
            . "use a name like 'Users'",
        ];
        yield 'controller suffix twice' => [
            static fn (): Throwable => new ControllerSuffixTwice(
                'Usercontroller',
                'UsercontrollerController',
                'Controller'
            ),
            Exception::class,
            "'Usercontroller' gives UsercontrollerController, with 'Controller' twice; "
            . "type the name without 'Controller'",
        ];
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider controllerErrors
     */
    public function testAControllerErrorIsAControllerThrowableAndNotAConsoleError(Closure $make): void
    {
        $error = $make();

        $this->assertInstanceOf(ControllerThrowable::class, $error);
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
