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

namespace Crest\Tests\Unit\Command\Route;

use Crest\Command\Route\ListCommand;
use Crest\Commands;
use Crest\Console\GlobalOptions;
use Crest\Console\Input;
use Crest\Console\Kernel;
use Crest\Console\Output;
use Crest\Console\Parsing\Binder;
use Crest\Console\Registry;
use Crest\Contracts\Generator\Action\ActionResolver;
use Crest\Tests\Support\ADR\StubActionResolver;
use Crest\Tests\Support\CapturesOutput;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function file_put_contents;
use function is_dir;
use function mkdir;
use function rmdir;
use function substr_count;

use const PHP_EOL;

final class ListCommandTest extends TestCase
{
    use CapturesOutput;
    use ScratchDirectory;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('route-list', 'src/Action');
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp("['flavor' => 'adr']");
        $this->captureStreams();
    }

    protected function tearDown(): void
    {
        $this->closeStreams();
        $this->removeScratchDirectory();
    }

    public function testAClassAfterASkippedClassIsListed(): void
    {
        // The resolver skips the first class that it is asked about, in the
        // order of the filesystem, which changes from one machine to the next.
        // So the test does not depend on the order of the files.
        $this->writeAction('Health', 'GetHealth', 'App\Action\Health');
        $this->writeAction('Session', 'PostSession', 'App\Action\Session');

        $resolver = new class () implements ActionResolver {
            private int $calls = 0;

            public function classFor(string $baseNamespace, string $method, string $path): string
            {
                return '';
            }

            public function methodFor(string $baseNamespace, string $class): string
            {
                return 'GET';
            }

            public function pathFor(string $baseNamespace, string $class): ?string
            {
                $this->calls++;

                return 1 === $this->calls ? null : '/' . $class;
            }
        };
        $command  = new ListCommand($resolver);

        $status = $command->handle(
            new Input(
                'route:list',
                (new Binder($command->define()->merge(GlobalOptions::globals())))->bind(['--directory', $this->root])
            ),
            new Output($this->stdout, $this->stderr, false)
        );

        $output = $this->readStdout();

        $this->assertSame(0, $status);
        $this->assertStringStartsWith('METHOD  PATH', $output);
        // The header and one row: the class after the skipped one.
        $this->assertSame(2, substr_count($output, PHP_EOL));
    }

    public function testAClassTheConventionWouldNotProduceIsSkipped(): void
    {
        // pathFor() returns null for a name the convention could not have
        // generated, so a stray helper in the action tree is not a route.
        $this->writeAction('Health', 'GetHealth', 'App\Action\Health');
        $this->writeAction('Health', 'SomeHelper', 'App\Action\Health');

        $this->runCommand();

        $output = $this->readStdout();

        $this->assertStringContainsString('GetHealth', $output);
        $this->assertStringNotContainsString('SomeHelper', $output);
    }

    public function testAClassWithAPathButNoMethodIsSkipped(): void
    {
        // The framework answers null for both or for neither. A resolver that
        // answers only the path shows that either null skips the class.
        $this->writeAction('Health', 'GetHealth', 'App\Action\Health');

        $command = new ListCommand(new StubActionResolver('', '/health'));

        $status = $command->handle(
            new Input(
                'route:list',
                (new Binder($command->define()->merge(GlobalOptions::globals())))->bind(['--directory', $this->root])
            ),
            new Output($this->stdout, $this->stderr, false)
        );

        $this->assertSame(0, $status);
        $this->assertSame(
            'no actions found in ' . $this->root . '/src/Action' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testAnActionThatFailsToLoadIsStillListed(): void
    {
        // The parent class does not exist, so require_once throws.
        mkdir($this->root . '/src/Action/Broken', 0o775, true);
        file_put_contents(
            $this->root . '/src/Action/Broken/GetBroken.php',
            "<?php\n\nnamespace App\\Action\\Broken;\n\nfinal class GetBroken extends \\App\\Missing\\Base\n{\n}\n"
        );

        $status = $this->runCommand();

        $output = $this->readStdout();

        $this->assertSame(0, $status);
        $this->assertStringContainsString('/broken', $output);
        $this->assertStringContainsString('App\Action\Broken\GetBroken', $output);
    }

    public function testARootLevelActionIsListed(): void
    {
        // No namespace segments at all, so the verb is the entire class name -
        // the edge of the derivation.
        file_put_contents(
            $this->root . '/src/Action/Get.php',
            "<?php\n\nnamespace App\Action;\n\nfinal class Get\n{\n}\n"
        );

        $this->runCommand();

        $this->assertStringContainsString('GET     /', $this->readStdout());
    }

    public function testDefinitionNamesItselfRouteList(): void
    {
        $this->assertSame('route:list', (new ListCommand())->define()->getName());
    }

    public function testListsAStaticRoute(): void
    {
        $this->writeAction('Health', 'GetHealth', 'App\Action\Health');

        $status = $this->runCommand();

        $output = $this->readStdout();

        $this->assertSame(0, $status);
        $this->assertStringContainsString('GET', $output);
        $this->assertStringContainsString('/health', $output);
        $this->assertStringContainsString('App\Action\Health\GetHealth', $output);
    }

    public function testNonPhpFilesAreIgnored(): void
    {
        // Two folders, each with an Action and a file that is not PHP. The walk
        // does not sort the files, but it completes one folder before it starts
        // the next. Thus, in each order that the filesystem gives, a file that
        // is not PHP comes before the Action of the second folder.
        $this->writeAction('Health', 'GetHealth', 'App\Action\Health');
        $this->writeAction('Status', 'GetStatus', 'App\Action\Status');
        file_put_contents($this->root . '/src/Action/Health/notes.md', 'not an action');
        file_put_contents($this->root . '/src/Action/Health/.gitkeep', '');
        file_put_contents($this->root . '/src/Action/Status/notes.md', 'not an action');

        $this->runCommand();

        $output = $this->readStdout();

        $this->assertStringContainsString('/health', $output);
        $this->assertStringContainsString('/status', $output);
        $this->assertStringNotContainsString('notes', $output);
    }

    public function testReportsWhenTheActionFolderDoesNotExist(): void
    {
        rmdir($this->root . '/src/Action');

        $status = $this->runCommand();

        $this->assertSame(0, $status);
        $this->assertSame(
            'no actions found in ' . $this->root . '/src/Action' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testReportsWhenThereAreNoActions(): void
    {
        $status = $this->runCommand();

        $this->assertSame(0, $status);
        $this->assertSame(
            'no actions found in ' . $this->root . '/src/Action' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testRoutesAreSortedByPath(): void
    {
        // A parent and its child: the shallower path sorts first, but the
        // directory walk descends into the subdirectory whenever the filesystem
        // hands it back first, so this only passes because the listing sorts.
        $this->writeAction('Store/Items', 'GetStoreItems', 'App\Action\Store\Items');
        $this->writeAction('Store', 'GetStore', 'App\Action\Store');
        $this->writeAction('Zebra', 'GetZebra', 'App\Action\Zebra');
        $this->writeAction('Alpha', 'GetAlpha', 'App\Action\Alpha');

        $this->runCommand();

        $expected = 'METHOD  PATH          ACTION' . PHP_EOL
            . 'GET     /alpha        App\Action\Alpha\GetAlpha' . PHP_EOL
            . 'GET     /store        App\Action\Store\GetStore' . PHP_EOL
            . 'GET     /store/items  App\Action\Store\Items\GetStoreItems' . PHP_EOL
            . 'GET     /zebra        App\Action\Zebra\GetZebra' . PHP_EOL;

        $this->assertSame($expected, $this->readStdout());
    }

    public function testShowsTrailingAttributesFromParams(): void
    {
        // The placeholder only appears if the Action was loaded and its
        // params() read - a name-only scan would print '/album/edit'.
        $this->writeAction(
            'Album/Edit',
            'GetAlbumEdit',
            'App\Action\Album\Edit',
            "    public static function params(): array\n"
            . "    {\n"
            . "        return ['id' => ['type' => 'string']];\n"
            . "    }\n"
        );

        $this->runCommand();

        $this->assertStringContainsString('/album/edit/{id}', $this->readStdout());
    }

    public function testTheMethodColumnIsWhateverTheResolverAnswered(): void
    {
        // TRACE is not in the framework's verb list and no rule crest could
        // hold would derive it from `GetHealth`. Only a command that asks the
        // resolver can print it.
        //
        // Nothing weaker distinguishes the two: for any class name the
        // convention would actually produce, deriving the verb locally and
        // asking the framework agree, which is why the whole suite passed
        // before this command stopped deriving it.
        $this->writeAction('Health', 'GetHealth', 'App\Action\Health');

        $command = new ListCommand(new StubActionResolver('', '/health', 'TRACE'));

        $status = $command->handle(
            new Input(
                'route:list',
                (new Binder($command->define()->merge(GlobalOptions::globals())))->bind(['--directory', $this->root])
            ),
            new Output($this->stdout, $this->stderr, false)
        );

        $expected = 'METHOD  PATH     ACTION' . PHP_EOL
            . 'TRACE   /health  App\Action\Health\GetHealth' . PHP_EOL;

        $this->assertSame(0, $status);
        $this->assertSame($expected, $this->readStdout());
    }

    public function testTheWholeTableIsRendered(): void
    {
        // Asserted whole: the header row, the column order, the verb and the
        // path are each built separately, and a substring check lets any one of
        // them be wrong while the others carry the assertion.
        $this->writeAction('Session', 'PostSession', 'App\Action\Session');
        $this->writeAction('Health', 'GetHealth', 'App\Action\Health');

        $this->runCommand();

        $expected = 'METHOD  PATH      ACTION' . PHP_EOL
            . 'GET     /health   App\Action\Health\GetHealth' . PHP_EOL
            . 'POST    /session  App\Action\Session\PostSession' . PHP_EOL;

        $this->assertSame($expected, $this->readStdout());
    }

    private function runCommand(): int
    {
        $registry = (new Registry())->add('route:list', ListCommand::class);
        $kernel   = new Kernel(
            Commands::NAME,
            $registry,
            Commands::PACKAGE,
            new Output($this->stdout, $this->stderr, false)
        );

        return $kernel->handle(['crest', 'route:list', '--directory', $this->root]);
    }

    private function writeAction(
        string $directory,
        string $class,
        string $namespace,
        string $body = ''
    ): void {
        $target = $this->root . '/src/Action/' . $directory;

        if (false === is_dir($target)) {
            mkdir($target, 0o775, true);
        }

        file_put_contents(
            $this->root . '/src/Action/' . $directory . '/' . $class . '.php',
            "<?php\n\nnamespace " . $namespace . ";\n\nfinal class " . $class . "\n{\n" . $body . "}\n"
        );
    }
}
