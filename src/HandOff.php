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

namespace Crest;

use Crest\Console\GlobalOptions;
use Crest\Console\Output;
use Crest\Console\Parsing\Binder;
use Crest\Contracts\Process\Runner;
use Crest\HandOff\Call;
use Crest\HandOff\Decision;
use Crest\Identity\Tool;
use Crest\Process\ShellRunner;
use Throwable;

use function array_slice;
use function dirname;
use function stream_isatty;

use const STDIN;

/**
 * Passes a project command from a global crest to the crest of the project.
 *
 * A global crest loads its own autoloader. The project commands need the
 * autoloader, the Phalcon and the crest version of the project. Thus, in a
 * project, a global crest runs <bin-dir>/crest of the project (by default
 * vendor/bin/crest, see Vendor) with the same arguments, and returns its exit
 * status.
 *
 * The project is the folder of crest.php, by the root rule of all commands
 * (Config::file()): the file that --config names, or the nearest crest.php
 * above --directory or the working directory.
 *
 * With a docker runtime in crest.php, the crest of the project runs in its
 * compose service: `docker compose exec <service> <bin-dir>/crest`. Thus a
 * v5 project works on a host without ext-phalcon.
 *
 * The host commands (HostCommands::HOST) and --version stay in the crest
 * that the user typed. The arguments are read with the rules of the parser:
 * Kernel::command() and Binder::extract().
 */
final class HandOff
{
    /**
     * The version of the hand-off protocol: HostCommands::HOST,
     * HostCommands::ON_HOST and the options of GlobalOptions::paths(). The
     * global crest sends it to the crest of the project in VARIABLE. Change
     * it when one of them changes.
     */
    public const PROTOCOL = 1;

    /**
     * The environment variable that holds the host root of the project, for
     * the crest in a container (Output::alias() in bin/crest).
     */
    public const ROOT_VARIABLE = 'CREST_HOST_ROOT';

    /**
     * The environment variable that holds the protocol of the global crest.
     */
    public const VARIABLE = 'CREST_HANDOFF';

    private readonly Call $call;

    private readonly Decision $decision;

    /**
     * @param string    $vendor   The vendor folder of the autoloader that the
     *                            running crest loaded.
     * @param bool|null $terminal Whether stdin is a terminal. Null asks the
     *                            stream.
     */
    public function __construct(string $vendor, ?Runner $runner = null, ?bool $terminal = null)
    {
        $this->call     = new Call($runner ?? new ShellRunner(), $terminal ?? stream_isatty(STDIN));
        $this->decision = new Decision($vendor);
    }

    /**
     * @param list<string> $argv
     *
     * @return int|null The exit status of the crest of the project. Null when
     *                  this crest runs the call.
     */
    public function run(array $argv, Output $output): ?int
    {
        $mismatch = $this->decision->mismatch();

        if (null !== $mismatch) {
            $output->error(Tool::NAME . ': ' . $mismatch);

            return 1;
        }

        $tokens = array_slice($argv, 1);

        if (false === $this->decision->isProjectCall($tokens)) {
            return null;
        }

        $paths = (new Binder(GlobalOptions::paths()))->extract($tokens);
        $file  = $this->decision->file($paths);

        if (null === $file) {
            return null;
        }

        $root = dirname($file);

        try {
            // Before any read of crest.php: the crest of the project reads it
            // in its kernel, and a second require can fail.
            if (true === $this->decision->isSelf($root)) {
                return null;
            }

            return $this->call->pass($file, $root, $tokens, $paths, $output);
        } catch (Throwable $throwable) {
            // As the kernel does: one crest line, not a PHP trace. A broken
            // crest.php or composer.json, or a missing docker, comes here.
            $output->error(Tool::NAME . ': ' . $throwable->getMessage());

            return 1;
        }
    }
}
