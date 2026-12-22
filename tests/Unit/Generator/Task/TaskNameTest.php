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

namespace Crest\Tests\Unit\Generator\Task;

use Crest\Generator\Task\Exceptions\TaskNotRunnable;
use Crest\Generator\Task\Exceptions\TaskSuffixTwice;
use Crest\Generator\Task\TaskName;
use PHPUnit\Framework\TestCase;

final class TaskNameTest extends TestCase
{
    /**
     * The name as typed, the class that it gives, and the name of the task.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function names(): iterable
    {
        yield 'one word' => ['Cleanup', 'CleanupTask', 'cleanup'];
        yield 'two words' => ['SendEmails', 'SendEmailsTask', 'send-emails'];
        yield 'the suffix typed' => ['CleanupTask', 'CleanupTask', 'cleanup'];
        yield 'an acronym' => ['APIKeys', 'APIKeysTask', 'a-p-i-keys'];
    }

    /**
     * The name as typed, and the class that it gives.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function unreachableNames(): iterable
    {
        yield 'a lowercase first letter' => ['cleanup', 'cleanupTask'];
        yield 'an underscore' => ['Send_Emails', 'Send_EmailsTask'];
    }

    /**
     * @dataProvider names
     */
    public function testAClassGivesTheNameOfItsTask(string $name, string $class, string $task): void
    {
        $this->assertSame($task, TaskName::of($name, $class));
    }

    /**
     * @dataProvider unreachableNames
     */
    public function testAClassThatTheDispatcherCannotFindStops(string $name, string $class): void
    {
        $this->expectException(TaskNotRunnable::class);
        $this->expectExceptionMessage(
            "'" . $name . "' gives " . $class . ", which the dispatcher cannot find from a task name; "
            . "use a name like 'Cleanup'"
        );

        TaskName::of($name, $class);
    }

    public function testASuffixTwoTimesStops(): void
    {
        $this->expectException(TaskSuffixTwice::class);
        $this->expectExceptionMessage(
            "'Cleanuptask' gives CleanuptaskTask, with 'Task' twice; type the name without 'Task'"
        );

        TaskName::of('Cleanuptask', 'CleanuptaskTask');
    }

    public function testTheSuffixIsTask(): void
    {
        $this->assertSame('Task', TaskName::SUFFIX);
    }
}
