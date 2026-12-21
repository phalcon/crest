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

namespace Crest\Tests\Unit\Generator\Action\Exceptions;

use Closure;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\Generator\Action\Exceptions\ActionThrowable;
use Crest\Generator\Action\Exceptions\Exception;
use Crest\Generator\Action\Exceptions\NoPhalcon;
use Crest\Generator\Action\Exceptions\SegmentAfterPlaceholder;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * The errors of the action component: each one has its own class, with
 * the text of 1.x.
 */
final class ErrorsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function actionErrors(): iterable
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
        yield 'no phalcon' => [
            static fn (): Throwable => new NoPhalcon('/srv'),
            Exception::class,
            "/srv has no Phalcon: install phalcon/phalcon or enable ext-phalcon, or set 'runtime' to docker in "
            . 'crest.php',
        ];
        yield 'segment after placeholder' => [
            static fn (): Throwable => new SegmentAfterPlaceholder('edit', '/album/edit/{id}'),
            Exception::class,
            "'edit' cannot follow a placeholder; arguments come last, so write the route as '/album/edit/{id}'",
        ];
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider actionErrors
     */
    public function testAnActionErrorIsAnActionThrowableAndNotAConsoleError(Closure $make): void
    {
        $error = $make();

        $this->assertInstanceOf(ActionThrowable::class, $error);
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
