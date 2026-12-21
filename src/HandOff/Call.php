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

namespace Crest\HandOff;

use Crest\Console\Kernel;
use Crest\Console\Output;
use Crest\Console\Parsing\Extracted;
use Crest\Contracts\Process\Runner;
use Crest\HandOff;
use Crest\HandOff\Exceptions\DockerNeedsRelativeDirs;
use Crest\Identity\HostCommands;
use Crest\Identity\Tool;
use Crest\Process\Compose;
use Crest\Project\Manifest;
use Crest\Project\Runtime;
use Crest\Project\Vendor;

use function array_slice;
use function basename;
use function in_array;
use function is_file;
use function is_string;
use function realpath;
use function sprintf;

use const PHP_BINARY;

/**
 * Runs the crest of the project with the call: on the host, or in the
 * compose service of a docker runtime.
 */
final readonly class Call
{
    /**
     * @param bool $terminal Whether stdin is a terminal.
     */
    public function __construct(private Runner $runner, private bool $terminal)
    {
    }

    /**
     * Runs the crest of the project: in its compose service for a docker
     * runtime, else with the PHP of the host. `serve` always runs on the host
     * (HostCommands::ON_HOST).
     *
     * Only the runtime key is read (Runtime::fromFile()).
     *
     * @param list<string> $tokens
     */
    public function pass(string $file, string $root, array $tokens, Extracted $paths, Output $output): int
    {
        $runtime = Runtime::fromFile($file);
        $docker  = true === $runtime->isDocker() && false === in_array($tokens[0] ?? '', HostCommands::ON_HOST, true);
        $binary  = $this->binDir($root, $docker) . '/crest';

        if (false === is_file(Vendor::path($root, $binary))) {
            $output->error(Tool::NAME . ': ' . $this->missing($root, $binary, $runtime));

            return 1;
        }

        if (true === $docker) {
            return $this->runner->run(
                $this->inContainer($runtime->service, $root, $binary, $tokens, $paths),
                $root
            );
        }

        return $this->runner->run([PHP_BINARY, Vendor::path($root, $binary), ...$tokens], null, $this->environment());
    }

    /**
     * The bin folder of the project. For a docker runtime, composer runs in
     * the container: the environment of this process does not count, and an
     * absolute folder is outside the bind mount.
     */
    private function binDir(string $root, bool $docker): string
    {
        $bin = Vendor::binDir($root, false === $docker);

        if (
            true === $docker
            && (true === Vendor::isAbsolute($bin) || true === Vendor::isAbsolute(Vendor::vendorDir($root, false)))
        ) {
            throw new DockerNeedsRelativeDirs();
        }

        return $bin;
    }

    /**
     * What the crest of the project gets in its environment: the protocol of
     * this crest.
     *
     * @return array<string, string>
     */
    private function environment(): array
    {
        return [HandOff::VARIABLE => (string) HandOff::PROTOCOL];
    }

    /**
     * The tokens for the crest in the container: without the options of
     * GlobalOptions::paths(), which hold host paths, and with only the file
     * name of --config. The container works in the root, the folder of the
     * config file, so the name finds the file there. The command name stays
     * first.
     *
     * @param list<string> $tokens
     *
     * @return list<string>
     */
    private function forContainer(array $tokens, Extracted $paths): array
    {
        $config  = $paths->option('config');
        $named   = true === is_string($config) ? ['--config=' . basename($config)] : [];
        $command = Kernel::command($tokens);

        if (null === $command) {
            return [...$named, ...$paths->rest];
        }

        return [$command, ...$named, ...array_slice($paths->rest, 1)];
    }

    /**
     * `docker compose exec` runs the crest of the project in its service.
     * The working folder of the service is the project root (A7). The crest
     * there gets the host root, and shows host paths.
     *
     * @param string       $binary The crest of the project, relative to the
     *                             root.
     * @param list<string> $tokens
     *
     * @return non-empty-list<string>
     */
    private function inContainer(string $service, string $root, string $binary, array $tokens, Extracted $paths): array
    {
        return [
            'docker',
            'compose',
            ...Compose::exec(
                $service,
                [$binary, ...$this->forContainer($tokens, $paths)],
                $this->terminal,
                // The full path: the root can be '.' with a relative --config.
                [...$this->environment(), HandOff::ROOT_VARIABLE => (string) realpath($root)]
            ),
        ];
    }

    /**
     * The project has crest.php but no <bin-dir>/crest, so no crest can run a
     * project command there. A project that requires crest has no vendor
     * folder yet. Another project must require crest first: this crest does
     * not have the autoloader and the Phalcon of the project.
     */
    private function missing(string $root, string $binary, Runtime $runtime): string
    {
        if (true === Manifest::requires($root, Tool::PACKAGE)) {
            return sprintf("%s has no %s; run 'crest install' or 'composer install' first", $root, $binary);
        }

        return sprintf(
            "%s does not require %s; run '%s'",
            $root,
            Tool::PACKAGE,
            $runtime->command('composer require --dev ' . Tool::PACKAGE)
        );
    }
}
