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

namespace Crest\Generator\Task;

use Crest\Generator\Handler\HandlerName;
use Crest\Generator\Task\Exceptions\TaskNotRunnable;
use Crest\Generator\Task\Exceptions\TaskSuffixTwice;

use function strlen;
use function substr;

/**
 * The name rule of a task of a Phalcon CLI application. make:task uses it,
 * because no command runs a task that the dispatcher cannot find.
 */
final class TaskName
{
    /**
     * The end of the name of each task class.
     */
    public const SUFFIX = 'Task';

    /**
     * The name that runs the task, after two checks of the name. Both stop
     * the command before it writes a file. The messages name what the user
     * typed.
     *
     * The part of the class name before the suffix must not end in the
     * suffix, in any case: `Cleanuptask` gives CleanuptaskTask.
     *
     * The name is the name of the handler (HandlerName): SendEmailsTask
     * gives `send-emails`. `cleanup` gives cleanupTask, but the name
     * `cleanup` looks for CleanupTask.
     */
    public static function of(string $name, string $class): string
    {
        $stem = substr($class, 0, -strlen(self::SUFFIX));

        if (true === HandlerName::repeats($stem, self::SUFFIX)) {
            throw new TaskSuffixTwice($name, $class, self::SUFFIX);
        }

        return HandlerName::of($stem) ?? throw new TaskNotRunnable($name, $class);
    }
}
