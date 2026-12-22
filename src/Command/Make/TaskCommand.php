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

namespace Crest\Command\Make;

use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Flavor\Flavor;
use Crest\Generator\Task\TaskName;
use Crest\Project\Layout;

use function sprintf;

/**
 * Generates a task of a Phalcon CLI application (#12), with a mainAction().
 *
 * The name must give a class that the dispatcher can find from a task name
 * (TaskName), because no command runs a task that it cannot find. Then crest
 * prints the command that runs the task and the default namespace of the
 * dispatcher (the stub fragment-guidance-task).
 *
 * handle() builds the values itself, and does not use replacements(): the
 * checks of the name in TaskName need the name as the user typed it.
 */
final class TaskCommand extends NamedArtifactCommand
{
    public function handle(Input $input, Output $output): int
    {
        $config    = $this->config($input);
        $name      = $input->argumentString('name');
        $placement = $this->placement($config, $name, $this->key(), $this->suffix());
        $values    = [
            'class'     => $placement->class,
            'cliScript' => Layout::CLI_SCRIPT,
            'namespace' => $placement->namespace,
            'task'      => TaskName::of($name, $placement->class),
        ];

        $this->writer($config)->render($placement->file, $this->key(), $values, true === $input->option('force'));

        $output->success(sprintf('Created %s', $placement->file));

        $this->guidance($config, $output, $values);

        return 0;
    }

    protected function description(): string
    {
        return 'Create a task';
    }

    protected function example(): string
    {
        return 'Cleanup';
    }

    protected function flavors(): array
    {
        return [Flavor::CLI];
    }

    protected function help(): string
    {
        return 'Creates a task of a Phalcon CLI application with a mainAction(). The name must give a class that the '
            . 'dispatcher can find from a task name: Cleanup gives CleanupTask, which runs with php cli.php cleanup. '
            . 'Then crest prints the default namespace of the dispatcher and the command that runs the task.';
    }

    protected function key(): string
    {
        return 'task';
    }

    protected function suffix(): string
    {
        return TaskName::SUFFIX;
    }
}
