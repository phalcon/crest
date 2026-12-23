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

namespace Crest\Tests\Unit;

use Crest\Paths;
use Crest\Tests\Support\ScratchDirectory;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

use function array_keys;
use function chmod;
use function copy;
use function dirname;
use function fclose;
use function file_get_contents;
use function file_put_contents;
use function function_exists;
use function getenv;
use function is_dir;
use function is_executable;
use function json_decode;
use function ksort;
use function mkdir;
use function posix_getgid;
use function posix_getuid;
use function preg_replace;
use function proc_close;
use function proc_open;
use function str_replace;
use function stream_get_contents;
use function strlen;
use function substr;

use const DIRECTORY_SEPARATOR;
use const JSON_THROW_ON_ERROR;
use const PATH_SEPARATOR;
use const PHP_BINARY;
use const PHP_EOL;
use const PHP_MAJOR_VERSION;
use const PHP_MINOR_VERSION;
use const PHP_OS_FAMILY;

/**
 * Runs the scripts of resources/skeleton as the release workflow and
 * `composer create-project` run them, with the real `crest new` of this
 * repository, in a scratch directory. A fake docker is first on the PATH: it
 * prints the security options of the file security-options, or fails when
 * the file docker-fails exists.
 */
final class SkeletonTest extends TestCase
{
    use ScratchDirectory;

    /**
     * The fake composer. It logs its arguments, and exits with FAKE_EXIT.
     */
    private const COMPOSER = <<<'PHP'
        <?php
        file_put_contents('{{ root }}/composer.log', implode(' ', array_slice($argv, 1)) . "\n", FILE_APPEND);
        exit((int) getenv('FAKE_EXIT'));
        PHP;

    /**
     * The fake docker. It answers `docker info --format ...` only.
     */
    private const DOCKER = <<<'SH'
        #!/bin/sh
        [ -f '{{ root }}/docker-fails' ] && exit 1
        cat '{{ root }}/security-options'
        SH;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('skeleton', 'bin', 'build', 'expected', 'work');

        file_put_contents($this->root . '/bin/docker', str_replace('{{ root }}', $this->root, self::DOCKER) . "\n");
        chmod($this->root . '/bin/docker', 0o755);
        file_put_contents($this->root . '/security-options', '[name=seccomp,profile=builtin]' . "\n");
        file_put_contents(
            $this->root . '/fake-composer.php',
            str_replace('{{ root }}', $this->root, self::COMPOSER) . "\n"
        );
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badNames(): iterable
    {
        yield 'a dot' => ['my.app'];
        yield 'an underscore first' => ['_app'];
        yield 'a space' => ['my app'];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function flavors(): iterable
    {
        yield 'mvc' => ['mvc', 'MVC'];
        yield 'adr' => ['adr', 'ADR'];
        yield 'cli' => ['cli', 'CLI'];
    }

    public function testADockerThatFailsKeepsTheHostIds(): void
    {
        $this->needPosix();
        file_put_contents($this->root . '/docker-fails', '');
        $project = $this->project('mvc', 'my-app');
        $this->setIds($project, 4321, 4321);

        [$status] = $this->runScript($project);

        $this->assertSame(0, $status);
        $this->assertSame($this->ids(posix_getuid(), posix_getgid()), $this->idsOf($project));
    }

    public function testAFailedLockRefreshGivesItsExitCode(): void
    {
        $project = $this->project('mvc', 'my-app');
        file_put_contents($project . '/composer.lock', '{}');

        [$status, , $stderr] = $this->runScript(
            $project,
            ['COMPOSER_BINARY' => $this->root . '/fake-composer.php', 'FAKE_EXIT' => '3']
        );

        $this->assertSame(3, $status);
        $this->assertSame(
            "crest-skeleton.php: 'composer update --lock --no-install --ignore-platform-reqs' failed;"
            . ' run it in my-app' . PHP_EOL,
            $stderr
        );
        // All the values are set, and no half-run script stays.
        $this->assertFileDoesNotExist($project . '/crest-skeleton.php');
        $this->assertStringNotContainsString('"name"', (string) file_get_contents($project . '/composer.json'));
        $this->assertStringContainsString('PROJECT_PREFIX=my-app', (string) file_get_contents($project . '/.env'));
    }

    /**
     * @dataProvider badNames
     */
    public function testAFolderNameThatCrestNewRefusesChangesNothing(string $name): void
    {
        $project = $this->project('mvc', $name);
        $before  = $this->tree($project);

        [$status, , $stderr] = $this->runScript($project);

        $this->assertSame(1, $status);
        $this->assertSame(
            "crest-skeleton.php: '" . $name . "' is not a valid project name:"
            . " use letters, digits, '-' and '_', with a letter or digit first;"
            . " rename the folder, then run 'php crest-skeleton.php' in it" . PHP_EOL,
            $stderr
        );
        $this->assertSame($before, $this->tree($project));
    }

    public function testAFolderWithTheSkeletonNameKeepsTheName(): void
    {
        // composer create-project with no folder: the folder has the name of
        // the package.
        $project = $this->project('mvc', 'crest-skeleton-mvc');

        [$status, $stdout, $stderr] = $this->runScript($project);

        $this->assertSame(0, $status, $stdout . $stderr);
        $this->assertSame($this->expected('mvc', 'crest-skeleton-mvc'), $this->tree($project));
    }

    /**
     * @dataProvider flavors
     */
    public function testBuildMakesTheSkeleton(string $flavor, string $label): void
    {
        $skeleton = $this->build($flavor);

        /** @var array<string, mixed> $composer */
        $composer = json_decode(
            (string) file_get_contents($skeleton . '/composer.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->assertSame($this->root . '/build/crest-skeleton-' . $flavor, $skeleton);
        $this->assertSame(
            ['name', 'description', 'license', 'type', 'require', 'require-dev', 'autoload', 'config', 'scripts'],
            array_keys($composer)
        );
        $this->assertSame('phalcon/crest-skeleton-' . $flavor, $composer['name']);
        $this->assertSame('A Phalcon ' . $label . ' project, made by crest new.', $composer['description']);
        $this->assertSame('BSD-3-Clause', $composer['license']);
        $this->assertSame(['post-create-project-cmd' => ['@php crest-skeleton.php']], $composer['scripts']);
        $this->assertSame(['php' => '>=8.2', 'phalcon/phalcon' => '^6.0'], $composer['require']);
        $this->assertFileEquals(
            Paths::root() . '/resources/skeleton/crest-skeleton.php',
            $skeleton . '/crest-skeleton.php'
        );
    }

    public function testBuildNeedsTwoArguments(): void
    {
        [$status, , $stderr] = $this->process(
            [PHP_BINARY, Paths::root() . '/resources/skeleton/build.php'],
            $this->root
        );

        $this->assertSame(1, $status);
        $this->assertSame('usage: build.php <mvc|adr|cli> <directory>' . PHP_EOL, $stderr);
    }

    public function testBuildRefusesAnotherFlavor(): void
    {
        [$status, , $stderr] = $this->process(
            [PHP_BINARY, Paths::root() . '/resources/skeleton/build.php', 'api', $this->root . '/build'],
            $this->root
        );

        $this->assertSame(1, $status);
        $this->assertSame('build.php: the flavor must be mvc, adr or cli' . PHP_EOL, $stderr);
        $this->assertDirectoryDoesNotExist($this->root . '/build/crest-skeleton-api');
    }

    public function testNoComposerLockMeansNoLockRefresh(): void
    {
        // composer create-project --no-install: no composer.lock.
        $project = $this->project('mvc', 'my-app');

        [$status] = $this->runScript($project, ['COMPOSER_BINARY' => $this->root . '/fake-composer.php']);

        $this->assertSame(0, $status);
        $this->assertFileDoesNotExist($this->root . '/composer.log');
    }

    public function testRootlessDockerGivesUidAndGidZero(): void
    {
        $this->needPosix();
        file_put_contents($this->root . '/security-options', '[name=seccomp,profile=builtin name=rootless]' . "\n");
        $project = $this->project('mvc', 'my-app');
        $this->setIds($project, 4321, 4321);

        [$status] = $this->runScript($project);

        $this->assertSame(0, $status);
        $this->assertSame($this->ids(0, 0), $this->idsOf($project));
    }

    public function testTheDockerfileGetsThePhpOfTheHost(): void
    {
        $project    = $this->project('mvc', 'my-app');
        $dockerfile = $project . '/resources/docker/Dockerfile';
        $text       = (string) file_get_contents($dockerfile);
        file_put_contents($dockerfile, (string) preg_replace('/^ARG PHP_VERSION=.*$/m', 'ARG PHP_VERSION=8.9', $text));

        [$status] = $this->runScript($project);

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            "\nARG PHP_VERSION=" . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . "\n",
            (string) file_get_contents($dockerfile)
        );
    }

    public function testTheLauncherIsExecutable(): void
    {
        if ('Windows' === PHP_OS_FAMILY) {
            $this->markTestSkipped('Windows has no execute bit');
        }

        // A zip from GitHub can lose the execute bit.
        $project = $this->project('mvc', 'my-app');
        chmod($project . '/crest', 0o644);

        [$status] = $this->runScript($project);

        $this->assertSame(0, $status);
        $this->assertTrue(is_executable($project . '/crest'));
    }

    public function testTheLockIsRefreshedWhenComposerLockExists(): void
    {
        // The script removes the name of composer.json, which is in the
        // content hash of composer.lock.
        $project = $this->project('mvc', 'my-app');
        file_put_contents($project . '/composer.lock', '{}');

        [$status] = $this->runScript($project, ['COMPOSER_BINARY' => $this->root . '/fake-composer.php']);

        $this->assertSame(0, $status);
        $this->assertFileExists($this->root . '/composer.log');
        $this->assertSame(
            'update --lock --no-install --ignore-platform-reqs --no-interaction' . "\n",
            (string) file_get_contents($this->root . '/composer.log')
        );
    }

    public function testTheNameStepSkipsGitVendorAndComposerLock(): void
    {
        // git and composer wrote these files: the skeleton name stays.
        $project = $this->project('mvc', 'my-app');
        $files   = [
            '.git/config'       => 'crest-skeleton-mvc',
            'composer.lock'     => '{"name": "crest-skeleton-mvc"}',
            'vendor/x/file.txt' => 'crest-skeleton-mvc',
        ];

        foreach ($files as $file => $content) {
            if (false === is_dir(dirname($project . '/' . $file))) {
                mkdir(dirname($project . '/' . $file), 0o775, true);
            }

            file_put_contents($project . '/' . $file, $content);
        }

        [$status, $stdout, $stderr] = $this->runScript($project);

        $this->assertSame(0, $status, $stdout . $stderr);

        foreach ($files as $file => $content) {
            $this->assertSame($content, (string) file_get_contents($project . '/' . $file), $file);
        }
    }

    /**
     * @dataProvider flavors
     */
    public function testTheProjectIsTheSameAsCrestNew(string $flavor): void
    {
        $project = $this->project($flavor, 'my-app');

        [$status, $stdout, $stderr] = $this->runScript($project);

        $this->assertSame(0, $status, $stdout . $stderr);
        $this->assertSame($this->expected($flavor, 'my-app'), $this->tree($project));
        $this->assertStringEndsWith('cd my-app && ./crest up' . PHP_EOL, $stdout);
    }

    public function testWithoutComposerBinaryTheScriptPrintsTheLockStep(): void
    {
        // A run by hand, after composer create-project --no-scripts.
        $project = $this->project('mvc', 'my-app');
        file_put_contents($project . '/composer.lock', '{}');

        [$status, $stdout] = $this->runScript($project);

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            'Run: composer update --lock --no-install --ignore-platform-reqs' . PHP_EOL,
            $stdout
        );
    }

    /**
     * Builds the skeleton of a flavor in the folder build of the scratch root.
     *
     * @return string The path of the skeleton.
     */
    private function build(string $flavor): string
    {
        $skeleton = $this->root . '/build/crest-skeleton-' . $flavor;

        if (true === is_dir($skeleton)) {
            return $skeleton;
        }

        [$status, $stdout, $stderr] = $this->process(
            [PHP_BINARY, Paths::root() . '/resources/skeleton/build.php', $flavor, $this->root . '/build'],
            $this->root
        );

        $this->assertSame(0, $status, $stdout . $stderr);

        return $skeleton;
    }

    private function copyTree(string $from, string $to): void
    {
        mkdir($to, 0o775, true);

        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        /** @var SplFileInfo $entry */
        foreach ($entries as $entry) {
            $target = $to . substr($entry->getPathname(), strlen($from));

            if (true === $entry->isDir()) {
                mkdir($target, 0o775, true);

                continue;
            }

            copy($entry->getPathname(), $target);
        }
    }

    /**
     * The files of `crest new <name>` for the flavor, as the script must
     * leave them: the Dockerfile with the PHP of the host, and .env with the
     * IDs of the user when the posix functions exist.
     *
     * @return array<string, string>
     */
    private function expected(string $flavor, string $name): array
    {
        [$status, $stdout, $stderr] = $this->process(
            [
                PHP_BINARY,
                Paths::root() . '/bin/crest',
                'new',
                $name,
                '--flavor=' . $flavor,
                '--phalcon=v6',
                '--php=8.2',
                '--no-interaction',
                '--directory=' . $this->root . '/expected',
            ],
            $this->root
        );

        $this->assertSame(0, $status, $stdout . $stderr);

        $files = $this->tree($this->root . '/expected/' . $name);

        $files['resources/docker/Dockerfile'] = (string) preg_replace(
            '/^ARG PHP_VERSION=8\.2$/m',
            'ARG PHP_VERSION=' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
            $files['resources/docker/Dockerfile']
        );

        if (true === function_exists('posix_getuid')) {
            $files['.env'] = (string) preg_replace(
                ['/^UID=.*$/m', '/^GID=.*$/m'],
                ['UID=' . posix_getuid(), 'GID=' . posix_getgid()],
                $files['.env']
            );
        }

        return $files;
    }

    /**
     * The lines UID= and GID= of a .env.
     */
    private function ids(int $uid, int $gid): string
    {
        return 'UID=' . $uid . "\n" . 'GID=' . $gid;
    }

    private function idsOf(string $project): string
    {
        $env = (string) file_get_contents($project . '/.env');

        return (string) preg_replace('/^.*?(UID=\d+\nGID=\d+).*$/s', '$1', $env);
    }

    private function needPosix(): void
    {
        if (false === function_exists('posix_getuid') || 'Windows' === PHP_OS_FAMILY) {
            $this->markTestSkipped('the script sets the IDs only with the posix functions');
        }
    }

    /**
     * Runs a command and waits for it.
     *
     * @param list<string>          $command
     * @param array<string, string> $environment More variables, on top of the
     *                                           environment of the test.
     *
     * @return array{int, string, string} The exit status, stdout and stderr.
     */
    private function process(array $command, string $folder, array $environment = []): array
    {
        $process = proc_open(
            $command,
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $folder,
            [...getenv(), ...$environment]
        );

        if (false === $process) {
            throw new RuntimeException('could not start ' . $command[0]);
        }

        fclose($pipes[0]);

        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);

        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $stdout, $stderr];
    }

    /**
     * A copy of the skeleton of a flavor in the folder work/<name>, as
     * `composer create-project` gives it before the script runs.
     *
     * @return string The path of the project.
     */
    private function project(string $flavor, string $name): string
    {
        $project = $this->root . '/work/' . $name;

        $this->copyTree($this->build($flavor), $project);

        return $project;
    }

    /**
     * Runs crest-skeleton.php in the project, as composer runs it. The fake
     * docker is first on the PATH. No COMPOSER_BINARY, unless the test gives
     * one.
     *
     * @param array<string, string> $environment
     *
     * @return array{int, string, string} The exit status, stdout and stderr.
     */
    private function runScript(string $project, array $environment = []): array
    {
        return $this->process(
            [PHP_BINARY, 'crest-skeleton.php'],
            $project,
            [
                'COMPOSER_BINARY' => '',
                'PATH'            => $this->root . '/bin' . PATH_SEPARATOR . (string) getenv('PATH'),
                ...$environment,
            ]
        );
    }

    /**
     * Other IDs in .env, so that a test sees the change of the script: the
     * user of a test can have the IDs of the stub (1000).
     */
    private function setIds(string $project, int $uid, int $gid): void
    {
        file_put_contents(
            $project . '/.env',
            (string) preg_replace(
                ['/^UID=.*$/m', '/^GID=.*$/m'],
                ['UID=' . $uid, 'GID=' . $gid],
                (string) file_get_contents($project . '/.env')
            )
        );
    }

    /**
     * The files of a folder: the path relative to the folder, with '/', and
     * the content. Sorted by path.
     *
     * @return array<string, string>
     */
    private function tree(string $folder): array
    {
        $files   = [];
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $entry */
        foreach ($entries as $entry) {
            $path         = str_replace(DIRECTORY_SEPARATOR, '/', substr($entry->getPathname(), strlen($folder) + 1));
            $files[$path] = (string) file_get_contents($entry->getPathname());
        }

        ksort($files);

        return $files;
    }
}
