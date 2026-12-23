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

namespace Crest\Tests\Unit\Command;

use Crest\Catalog\StubPaths;
use Crest\Command\ComposeCommand;
use Crest\Command\DownCommand;
use Crest\Command\InstallCommand;
use Crest\Command\NewCommand;
use Crest\Command\UpCommand;
use Crest\Identity\HostCommands;
use Crest\Paths;
use Crest\Stub\Stub;
use Crest\Tests\Support\GeneratesInAScratchProject;
use Crest\Tests\Support\Process\FakeRunner;
use Crest\Tests\Support\RunsACommandDirectly;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function array_slice;
use function chmod;
use function fclose;
use function file_get_contents;
use function file_put_contents;
use function implode;
use function mkdir;
use function preg_match_all;
use function proc_close;
use function proc_open;
use function sort;
use function str_replace;
use function stream_get_contents;

use const PHP_EOL;
use const PHP_OS_FAMILY;

/**
 * Runs the launcher that `crest new` writes (./crest), as a user does. A fake
 * docker, first on the PATH, prints its working folder and then each argument
 * on its own line, and exits with status 3. stdin is a pipe, not a terminal,
 * so the launcher adds -T.
 */
final class LauncherTest extends TestCase
{
    use GeneratesInAScratchProject;
    use RunsACommandDirectly;

    protected function setUp(): void
    {
        $this->startScratchProject('launcher', 'bin');

        file_put_contents(
            $this->root . '/bin/docker',
            "#!/bin/sh\n\npwd\nprintf '%s\\n' \"\$@\"\n\nexit 3\n"
        );
        chmod($this->root . '/bin/docker', 0o755);

        if ('Windows' === PHP_OS_FAMILY) {
            $this->markTestSkipped('the launcher is a POSIX shell script');
        }
    }

    protected function tearDown(): void
    {
        $this->endScratchProject();
    }

    /**
     * @return iterable<string, array{string, class-string<ComposeCommand>}>
     */
    public static function composeCommands(): iterable
    {
        yield 'down' => ['down', DownCommand::class];
        yield 'install' => ['install', InstallCommand::class];
        yield 'up' => ['up', UpCommand::class];
    }

    public function testACallFromASubfolderRunsInTheProjectRoot(): void
    {
        $project = $this->create(['--flavor', 'adr']);
        $this->install($project);

        [$status, $stdout] = $this->launch($project . '/src/Action', '../../crest', ['route:list']);

        $this->assertSame(3, $status);
        $this->assertSame(
            $this->crestCall($project, 'app', 'route:list'),
            $stdout
        );
    }

    public function testAFolderWithASpaceAboveTheProjectIsNoProblem(): void
    {
        $parent = $this->root . '/my projects';

        $this->runThroughKernel('new', NewCommand::class, ['my-app', '--directory', $parent]);

        $project = $parent . '/my-app';
        $this->install($project);

        [$status, $stdout] = $this->launch($this->root, $project . '/crest', ['route:list']);

        $this->assertSame(3, $status);
        $this->assertSame(
            $this->crestCall($project, 'app', 'route:list'),
            $stdout
        );
    }

    public function testAnArgumentWithASpaceReachesTheServiceUnchanged(): void
    {
        $project = $this->create();
        $this->install($project);

        [$status, $stdout] = $this->launch($project, './crest', ['make:action', 'GET', '/a b']);

        $this->assertSame(3, $status);
        $this->assertSame(
            $this->crestCall($project, 'app', 'make:action', 'GET', '/a b'),
            $stdout
        );
    }

    public function testAnExportedCdpathDoesNotMoveTheLauncher(): void
    {
        // With CDPATH, a relative `cd my-app` can go to another folder with
        // the same name, and cd then prints that folder.
        $project = $this->create();
        $this->install($project);
        mkdir($this->root . '/elsewhere/my-app', 0o775, true);

        [$status, $stdout] = $this->launch(
            $this->root,
            'my-app/crest',
            ['route:list'],
            ['CDPATH' => $this->root . '/elsewhere']
        );

        $this->assertSame(3, $status);
        $this->assertSame(
            $this->crestCall($project, 'app', 'route:list'),
            $stdout
        );
    }

    public function testAProjectCommandBeforeTheInstallIsRefused(): void
    {
        // O1: without vendor/bin/crest, docker does not run.
        $project = $this->create();

        [$status, $stdout, $stderr] = $this->launch($project, './crest', ['route:list']);

        $this->assertSame(1, $status);
        $this->assertSame('', $stdout);
        $this->assertSame("crest: run './crest install' first" . PHP_EOL, $stderr);
    }

    public function testAProjectCommandRunsInTheService(): void
    {
        $project = $this->create();
        $this->install($project);

        [$status, $stdout] = $this->launch($project, './crest', ['route:list', '--trace']);

        $this->assertSame(3, $status);
        $this->assertSame(
            $this->crestCall($project, 'app', 'route:list', '--trace'),
            $stdout
        );
    }

    public function testDownStopsTheContainersOnTheHost(): void
    {
        $project = $this->create();

        [$status, $stdout] = $this->launch($project, './crest', ['down', '--volumes']);

        $this->assertSame(3, $status);
        $this->assertSame($this->docker($project, 'compose', 'down', '--volumes'), $stdout);
    }

    public function testInstallRunsComposerInTheService(): void
    {
        // No vendor/bin/crest yet: install makes it.
        $project = $this->create();

        [$status, $stdout] = $this->launch($project, './crest', ['install', '--no-dev']);

        $this->assertSame(3, $status);
        $this->assertSame(
            $this->docker($project, 'compose', 'exec', '-T', 'app', 'composer', 'install', '--no-dev'),
            $stdout
        );
    }

    public function testNoArgumentGivesTheListingOfTheService(): void
    {
        $project = $this->create();
        $this->install($project);

        [$status, $stdout] = $this->launch($project, './crest', []);

        $this->assertSame(3, $status);
        $this->assertSame($this->crestCall($project, 'app'), $stdout);
    }

    public function testOneLineNamesTheCrestOfTheProject(): void
    {
        // For a custom vendor-dir or bin-dir, the user changes one line.
        $project  = $this->create();
        $launcher = (string) file_get_contents($project . '/crest');

        file_put_contents(
            $project . '/crest',
            str_replace('crest=vendor/bin/crest', 'crest=lib/bin/crest', $launcher)
        );
        mkdir($project . '/lib/bin', 0o775, true);
        file_put_contents($project . '/lib/bin/crest', '');

        [$status, $stdout] = $this->launch($project, 'sh', ['crest', 'route:list']);

        $this->assertSame(3, $status);
        $this->assertSame(
            $this->docker(
                $project,
                'compose',
                'exec',
                '-e',
                'CREST_HOST_ROOT=' . $project,
                '-T',
                'app',
                'lib/bin/crest',
                'route:list'
            ),
            $stdout
        );
    }

    public function testShRunsTheLauncherWithoutItsMode(): void
    {
        // A copy that lost the executable bit.
        $project = $this->create();
        $this->install($project);
        chmod($project . '/crest', 0o644);

        [$status, $stdout] = $this->launch($project, 'sh', ['crest', 'route:list']);

        $this->assertSame(3, $status);
        $this->assertSame(
            $this->crestCall($project, 'app', 'route:list'),
            $stdout
        );
    }

    public function testTheLauncherRunsExactlyTheComposeCommandsOnTheHost(): void
    {
        // The launcher keeps its own list of host commands. This holds the
        // list to HostCommands::COMPOSE.
        preg_match_all(
            '/^\s+(\w+)\)/m',
            (string) file_get_contents(
                StubPaths::packagedPath(Paths::stubs(), 'shared/' . Stub::PROJECT_PREFIX . 'launcher')
            ),
            $matches
        );

        $labels = $matches[1];
        sort($labels);

        $this->assertSame(HostCommands::COMPOSE, $labels);
    }

    /**
     * @dataProvider composeCommands
     *
     * @param class-string<ComposeCommand> $class
     */
    public function testTheLauncherRunsTheComposeOfTheCrestCommand(string $name, string $class): void
    {
        // The launcher is a shell script with its own copy of each docker
        // compose call. Without a terminal, as here, both add -T where they
        // must.
        $project = $this->create();
        $runner  = new FakeRunner();

        [, $stdout] = $this->launch($project, './crest', [$name]);

        $this->handleDirectly(new $class($runner, false), ['--directory', $project]);

        $this->assertSame($project, $runner->calls[0][1]);
        $this->assertSame($this->docker($project, ...array_slice($runner->calls[0][0], 1)), $stdout);
    }

    public function testTheServiceComesFromNew(): void
    {
        $project = $this->create(['--service', 'web']);
        $this->install($project);

        [$status, $stdout] = $this->launch($project, './crest', ['route:list']);

        $this->assertSame(3, $status);
        $this->assertSame(
            $this->crestCall($project, 'web', 'route:list'),
            $stdout
        );
    }

    public function testUpStartsTheContainersOnTheHost(): void
    {
        $project = $this->create();

        [$status, $stdout] = $this->launch($project, './crest', ['up', '--build']);

        $this->assertSame(3, $status);
        $this->assertSame($this->docker($project, 'compose', 'up', '-d', '--build'), $stdout);
    }

    /**
     * Runs `crest new my-app` in the scratch root, without questions.
     *
     * @param list<string> $options
     *
     * @return string The project folder.
     */
    private function create(array $options = []): string
    {
        $this->runProjectCommand('new', NewCommand::class, ['my-app', ...$options]);

        return $this->root . '/my-app';
    }

    /**
     * The output of the fake docker for a crest command of the launcher. The
     * crest in the container gets the host folder of the project.
     */
    private function crestCall(string $project, string $service, string ...$arguments): string
    {
        return $this->docker(
            $project,
            'compose',
            'exec',
            '-e',
            'CREST_HOST_ROOT=' . $project,
            '-T',
            $service,
            'vendor/bin/crest',
            ...$arguments
        );
    }

    /**
     * The output of the fake docker: its working folder, then each argument.
     */
    private function docker(string $folder, string ...$arguments): string
    {
        return $folder . PHP_EOL . implode(PHP_EOL, $arguments) . PHP_EOL;
    }

    /**
     * After `./crest install`, the project has vendor/bin/crest.
     */
    private function install(string $project): void
    {
        mkdir($project . '/vendor/bin', 0o775, true);
        file_put_contents($project . '/vendor/bin/crest', '');
    }

    /**
     * @param list<string>          $arguments
     * @param array<string, string> $environment More variables, after PATH.
     *
     * @return array{int, string, string} The exit status, stdout and stderr.
     */
    private function launch(string $folder, string $command, array $arguments, array $environment = []): array
    {
        $process = proc_open(
            [$command, ...$arguments],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $folder,
            ['PATH' => $this->root . '/bin:/usr/bin:/bin', ...$environment]
        );

        if (false === $process) {
            throw new RuntimeException('could not start ' . $command);
        }

        fclose($pipes[0]);

        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);

        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $stdout, $stderr];
    }
}
