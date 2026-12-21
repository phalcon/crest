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

use Crest\Console\GlobalOptions;
use Crest\Console\Kernel;
use Crest\Console\Parsing\Extracted;
use Crest\Contracts\Process\Exceptions\ProcessThrowable;
use Crest\Contracts\Project\Exceptions\ProjectThrowable;
use Crest\HandOff;
use Crest\Identity\HostCommands;
use Crest\Identity\Tool;
use Crest\Project\Config;
use Crest\Project\ProjectSelector;
use Crest\Project\Vendor;

use function getenv;
use function in_array;
use function is_string;
use function realpath;
use function sprintf;

/**
 * Decides if the crest of the project gets the call: the protocol of the
 * global crest, the command, the crest.php of the project and the crest
 * that runs.
 */
final readonly class Decision
{
    /**
     * @param string $vendor The vendor folder of the autoloader that the
     *                       running crest loaded.
     */
    public function __construct(private string $vendor)
    {
    }

    /**
     * The crest.php of the project, by the root rule. Null when there is
     * none. Null also when the path in an option does not exist: this crest
     * then runs the call and reports the path.
     */
    public function file(Extracted $paths): ?string
    {
        $directory = $this->path($paths, 'directory');
        $start     = realpath('' === $directory ? '.' : $directory);

        if (false === $start) {
            return null;
        }

        try {
            return Config::file(new ProjectSelector($start, $this->path($paths, 'config')));
        } catch (ProcessThrowable | ProjectThrowable) {
            return null;
        }
    }

    /**
     * The listing (no command, or an option first) and each command that is
     * not a host command belong to the project. --version gives the version
     * of the crest that the user typed.
     *
     * @param list<string> $tokens
     */
    public function isProjectCall(array $tokens): bool
    {
        $command = Kernel::command($tokens);

        if (null === $command) {
            return false === in_array($tokens[0] ?? null, GlobalOptions::VERSION, true);
        }

        return false === in_array($command, HostCommands::HOST, true);
    }

    /**
     * The crest of the project is this crest: it runs with the autoloader in
     * the vendor folder of the root. Without this check, the crest of the
     * project passes the call to itself for ever. The package folder cannot
     * tell: with a symlinked path repository, a global crest and the crest of
     * the project have the same package folder.
     */
    public function isSelf(string $root): bool
    {
        return realpath(Vendor::path($root, Vendor::vendorDir($root, true))) === realpath($this->vendor);
    }

    /**
     * The error when the global crest that passed this call has another
     * protocol. Null when it has this protocol, or when no global crest
     * passed the call: the user ran this crest directly.
     */
    public function mismatch(): ?string
    {
        $received = getenv(HandOff::VARIABLE);

        if (false === $received || (string) HandOff::PROTOCOL === $received) {
            return null;
        }

        $newer = (int) $received > HandOff::PROTOCOL;

        return sprintf(
            'the global crest is %s than the crest of this project (hand-off %s, this crest %d); run %s',
            true === $newer ? 'newer' : 'older',
            $received,
            HandOff::PROTOCOL,
            true === $newer
                ? sprintf("'composer update %s' in the project", Tool::PACKAGE)
                : sprintf("'composer global update %s'", Tool::PACKAGE)
        );
    }

    /**
     * The value of a path option. Empty when the option is absent or has no
     * value: then the working directory, or no config file.
     */
    private function path(Extracted $paths, string $name): string
    {
        $value = $paths->option($name);

        return true === is_string($value) ? $value : '';
    }
}
