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

namespace Crest\Tests\Unit\Generator\Task\Exceptions;

use Closure;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\Generator\Task\Exceptions\TaskThrowable;
use Crest\Generator\Task\Exceptions\Exception;
use Crest\Generator\Task\Exceptions\TaskNotRunnable;
use Crest\Generator\Task\Exceptions\TaskSuffixTwice;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * The errors of the task component: each one has its own class.
 */
final class ErrorsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable, class-string, string}>
     */
    public static function errors(): iterable
    {
        yield 'task not runnable' => [
            static fn (): Throwable => new TaskNotRunnable('cleanup', 'cleanupTask'),
            Exception::class,
            "'cleanup' gives cleanupTask, which the dispatcher cannot find from a task name; "
            . "use a name like 'Cleanup'",
        ];
        yield 'task suffix twice' => [
            static fn (): Throwable => new TaskSuffixTwice('Cleanuptask', 'CleanuptaskTask', 'Task'),
            Exception::class,
            "'Cleanuptask' gives CleanuptaskTask, with 'Task' twice; type the name without 'Task'",
        ];
    }

    /**
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function taskErrors(): iterable
    {
        foreach (self::errors() as $name => [$make]) {
            yield $name => [$make];
        }
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider taskErrors
     */
    public function testATaskErrorIsATaskThrowableAndNotAConsoleError(Closure $make): void
    {
        $error = $make();

        $this->assertInstanceOf(TaskThrowable::class, $error);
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
