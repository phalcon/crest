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
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function array_values;
use function chmod;
use function dirname;
use function fclose;
use function file_put_contents;
use function getenv;
use function is_dir;
use function mkdir;
use function proc_close;
use function proc_open;
use function stream_get_contents;
use function trim;

use const PHP_OS_FAMILY;

/**
 * Runs resources/skeleton/publish.sh on clones that the test makes with
 * `git init`, and skeletons that it writes by hand. The script commits and
 * tags in the clone, and prints the refs to push.
 */
final class SkeletonPublishTest extends TestCase
{
    use ScratchDirectory;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('publish');

        if ('Windows' === PHP_OS_FAMILY) {
            $this->markTestSkipped('the publish script is a POSIX shell script');
        }

        $this->git($this->root, 'init', '-q', '-b', 'master', 'clone');
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badTags(): iterable
    {
        yield 'a branch' => ['master'];
        yield 'no v' => ['1.0.2'];
        yield 'two parts' => ['v1.0'];
        yield 'four parts' => ['v1.0.2.1'];
        yield 'an empty part' => ['v1..2'];
        yield 'a pre-release' => ['v1.1.0-rc1'];
        yield 'a pre-release with no dash' => ['v1.1.0rc1'];
    }

    public function testANewTagWithNoChangeTagsTheHead(): void
    {
        $this->publish($this->skeleton('one', ['composer.json' => '{}']), 'v1.0.2');

        [$status, $stdout] = $this->publish($this->root . '/one', 'v1.0.3');

        $this->assertSame(0, $status);
        $this->assertSame("refs/tags/v1.0.3\n", $stdout);
        $this->assertSame($this->commitOf('v1.0.2'), $this->commitOf('v1.0.3'));
        $this->assertSame('1', $this->git('clone', 'rev-list', '--count', 'master'));
    }

    public function testAnOlderLineGetsItsTagOnly(): void
    {
        $this->publish($this->skeleton('new', ['composer.json' => '{"new": true}']), 'v1.1.0');

        [$status, $stdout] = $this->publish($this->skeleton('old', ['composer.json' => '{"old": true}']), 'v1.0.4');

        $this->assertSame(0, $status);
        $this->assertSame("refs/tags/v1.0.4\n", $stdout);
        $this->assertSame($this->commitOf('v1.1.0'), $this->commitOf('master'));
        $this->assertSame('{"old": true}', $this->git('clone', 'show', 'v1.0.4:composer.json'));
    }

    public function testARemovedFileGoes(): void
    {
        $this->publish($this->skeleton('one', ['a.txt' => 'a', 'b.txt' => 'b']), 'v1.0.2');

        [$status, $stdout] = $this->publish($this->skeleton('two', ['a.txt' => 'a']), 'v1.0.3');

        $this->assertSame(0, $status);
        $this->assertSame("refs/heads/master\nrefs/tags/v1.0.3\n", $stdout);
        $this->assertSame('a.txt', $this->git('clone', 'ls-tree', '-r', '--name-only', 'v1.0.3'));
    }

    public function testAReRunWithTheSameTreePushesNothing(): void
    {
        $skeleton = $this->skeleton('one', ['composer.json' => '{}']);
        $this->publish($skeleton, 'v1.0.2');

        [$status, $stdout, $stderr] = $this->publish($skeleton, 'v1.0.2');

        $this->assertSame(0, $status, $stderr);
        $this->assertSame('', $stdout);
        $this->assertSame('1', $this->git('clone', 'rev-list', '--count', 'master'));
    }

    /**
     * @dataProvider badTags
     */
    public function testATagThatIsNotAReleaseStops(string $tag): void
    {
        [$status, $stdout, $stderr] = $this->publish($this->skeleton('one', ['composer.json' => '{}']), $tag);

        $this->assertSame(1, $status);
        $this->assertSame('', $stdout);
        $this->assertSame(
            'publish.sh: the tag ' . $tag . " is not a release tag (vMAJOR.MINOR.PATCH)\n",
            $stderr
        );
        $this->assertSame('', $this->git('clone', 'tag', '--list'));
        $this->assertFileDoesNotExist($this->root . '/clone/composer.json');
    }

    public function testATagWithOtherContentStops(): void
    {
        $skeleton = $this->skeleton('one', ['composer.json' => '{}']);
        $this->publish($skeleton, 'v1.0.2');
        file_put_contents($skeleton . '/composer.json', '{"changed": true}');

        [$status, $stdout, $stderr] = $this->publish($skeleton, 'v1.0.2');

        $this->assertSame(1, $status);
        $this->assertSame('', $stdout);
        $this->assertSame(
            "publish.sh: the tag v1.0.2 exists with other content; a published tag never moves\n",
            $stderr
        );
        $this->assertSame('1', $this->git('clone', 'rev-list', '--count', 'master'));
    }

    public function testTheFirstPublishPushesMasterAndTheTag(): void
    {
        $skeleton = $this->skeleton('one', ['composer.json' => '{}', 'crest' => "#!/bin/sh\n"]);
        chmod($skeleton . '/crest', 0o755);

        [$status, $stdout, $stderr] = $this->publish($skeleton, 'v1.0.2');

        $this->assertSame(0, $status, $stderr);
        $this->assertSame("refs/heads/master\nrefs/tags/v1.0.2\n", $stdout);
        $this->assertSame(
            'crest v1.0.2|github-actions[bot]|41898282+github-actions[bot]@users.noreply.github.com'
            . '|github-actions[bot]|41898282+github-actions[bot]@users.noreply.github.com',
            $this->git('clone', 'log', '--format=%s|%an|%ae|%cn|%ce', 'master')
        );
        $this->assertSame($this->commitOf('master'), $this->commitOf('v1.0.2'));

        $files = $this->git('clone', 'ls-tree', 'v1.0.2');

        $this->assertMatchesRegularExpression('/^100755 blob \w+\tcrest$/m', $files);
        $this->assertMatchesRegularExpression('/^100644 blob \w+\tcomposer\.json$/m', $files);
    }

    /**
     * The commit of a ref of the clone.
     */
    private function commitOf(string $ref): string
    {
        return $this->git('clone', 'rev-parse', $ref . '^{commit}');
    }

    /**
     * Runs git in a folder of the scratch root and gives its trimmed stdout.
     */
    private function git(string $folder, string ...$arguments): string
    {
        [$status, $stdout, $stderr] = $this->process(array_values(['git', ...$arguments]), $this->path($folder));

        $this->assertSame(0, $status, $stderr);

        return trim($stdout);
    }

    private function path(string $folder): string
    {
        return $folder === $this->root ? $folder : $this->root . '/' . $folder;
    }

    /**
     * Runs a command and waits for it.
     *
     * @param list<string> $command
     *
     * @return array{int, string, string} The exit status, stdout and stderr.
     */
    private function process(array $command, string $folder): array
    {
        $process = proc_open(
            $command,
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $folder,
            [...getenv(), 'GIT_CONFIG_NOSYSTEM' => '1', 'HOME' => $this->root]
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
     * Runs the publish script on the clone.
     *
     * @return array{int, string, string} The exit status, stdout and stderr.
     */
    private function publish(string $skeleton, string $tag): array
    {
        return $this->process(
            ['sh', Paths::root() . '/resources/skeleton/publish.sh', $skeleton, $this->root . '/clone', $tag],
            $this->root
        );
    }

    /**
     * Writes a skeleton: a folder of the scratch root with these files.
     *
     * @param array<string, string> $files Name => content.
     */
    private function skeleton(string $name, array $files): string
    {
        $folder = $this->root . '/' . $name;

        if (false === is_dir($folder)) {
            mkdir($folder);
        }

        foreach ($files as $file => $content) {
            if (false === is_dir(dirname($folder . '/' . $file))) {
                mkdir(dirname($folder . '/' . $file), 0o775, true);
            }

            file_put_contents($folder . '/' . $file, $content);
        }

        return $folder;
    }
}
