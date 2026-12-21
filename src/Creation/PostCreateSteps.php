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

namespace Crest\Creation;

use Crest\Console\Output;
use Crest\Contracts\Process\Runner;
use Crest\Creation\Exceptions\StepsNotRead;
use Crest\Creation\Exceptions\StubFlavorChanged;
use Crest\Flavor\Flavors;
use Crest\Identity\Tool;
use Crest\Paths;
use Crest\Project\Steps;
use Crest\Stub\Stub;
use Throwable;

use function array_map;
use function array_slice;
use function count;
use function escapeshellarg;
use function implode;
use function sprintf;
use function str_contains;

use const PHP_BINARY;

/**
 * The commands of the `new` key of the crest.php that `crest new` has just
 * written (Steps), and their run.
 */
final class PostCreateSteps
{
    public function __construct(private readonly Runner $runner)
    {
    }

    /**
     * Quoted when the word has a space, so that the line works when pasted.
     */
    public static function quote(string $word): string
    {
        return true === str_contains($word, ' ') ? escapeshellarg($word) : $word;
    }

    /**
     * Runs the commands of the `new` key in the project, in order. The first
     * command that fails stops the list, and its exit status is the result.
     * The output of each command goes directly to the terminal.
     *
     * @param list<non-empty-list<string>> $steps
     */
    public function run(Output $output, array $steps, string $target, string $shown): int
    {
        foreach ($steps as $step) {
            $display = $this->display($step);

            $output->line('Running: ' . $display);

            $status = $this->runner->run($this->program($step), $target);

            if (0 !== $status) {
                $output->error(
                    sprintf(
                        "%s: '%s' failed with exit status %d; the files in %s/ stay",
                        Tool::NAME,
                        $display,
                        $status,
                        $shown
                    )
                );

                return $status;
            }
        }

        $count = count($steps);

        $output->success(
            sprintf("Ran %d %s from the 'new' key of crest.php", $count, 1 === $count ? 'command' : 'commands')
        );

        return 0;
    }

    /**
     * The `new` key of the crest.php that this command has just written. A
     * bad key, or a file that PHP cannot parse, comes from a published
     * project-config stub: the packaged stub has no key. A change to the
     * written crest.php does nothing, so the error names the stub that `new`
     * used: a copy in the flavor folder or in the shared folder. The files
     * stay, and nothing runs.
     *
     * @return list<non-empty-list<string>>
     */
    public function steps(string $target, string $shown, Stub $stub, string $flavor): array
    {
        $file = ProjectFiles::FILES[Stub::PROJECT_PREFIX . 'config'];

        try {
            $this->checkFlavor($target . '/' . $file, $flavor);

            return Steps::fromFile($target . '/' . $file);
        } catch (Throwable $throwable) {
            throw new StepsNotRead(
                $shown,
                $file,
                $throwable->getMessage(),
                $stub->resolve(Stub::PROJECT_PREFIX . 'config')
            );
        }
    }

    /**
     * The written crest.php must have the flavor of the project. A published
     * project-config copy with a fixed flavor gives another one, and the
     * commands of crest then treat the project as that flavor. No key is mvc,
     * as Config reads it.
     */
    private function checkFlavor(string $file, string $flavor): void
    {
        /** @var array<string, mixed> $declared */
        $declared = require $file;
        $written  = $declared['flavor'] ?? Flavors::DEFAULT->value;

        if ($flavor !== $written) {
            throw new StubFlavorChanged($written, $flavor);
        }
    }

    /**
     * The words of a step, as a user types them in a shell.
     *
     * @param non-empty-list<string> $step
     */
    private function display(array $step): string
    {
        return implode(' ', array_map(self::quote(...), $step));
    }

    /**
     * The argv for the runner. The word `crest` runs the crest that runs this
     * command, with the same PHP: the user can have no crest on the PATH.
     *
     * @param non-empty-list<string> $step
     *
     * @return non-empty-list<string>
     */
    private function program(array $step): array
    {
        if (Tool::NAME !== $step[0]) {
            return $step;
        }

        return [PHP_BINARY, Paths::root() . '/bin/crest', ...array_slice($step, 1)];
    }
}
