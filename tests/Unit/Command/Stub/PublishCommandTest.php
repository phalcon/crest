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

namespace Crest\Tests\Unit\Command\Stub;

use Crest\Catalog\Catalog;
use Crest\Catalog\StubPaths;
use Crest\Command\Exceptions\NotAStubName;
use Crest\Command\Make\CommandCommand;
use Crest\Command\Stub\PublishCommand;
use Crest\Paths;
use Crest\Stub\Stub;
use Crest\Tests\Support\GeneratesInAScratchProject;
use Crest\Tests\Support\RunsACommandDirectly;
use Crest\Tests\Support\WritesStubLists;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function array_map;
use function basename;
use function chdir;
use function dirname;
use function file_get_contents;
use function file_put_contents;
use function mkdir;
use function preg_match_all;
use function sort;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;
use function substr_count;
use function unlink;

use const DIRECTORY_SEPARATOR;
use const PHP_EOL;

final class PublishCommandTest extends TestCase
{
    use GeneratesInAScratchProject;
    use RunsACommandDirectly;
    use WritesStubLists;

    protected function setUp(): void
    {
        $this->startScratchProject('stub-publish', 'src/Action');
        $this->writeCrestPhp("['flavor' => 'adr']");
    }

    protected function tearDown(): void
    {
        $this->endScratchProject();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function flavors(): iterable
    {
        yield 'adr' => ['adr'];
        yield 'cli' => ['cli'];
        yield 'mvc' => ['mvc'];
    }

    public function testACliProjectPublishesItsStubsAndTheSharedStubs(): void
    {
        // A fragment is published by name only, also the guidance of
        // make:task.
        file_put_contents($this->root . '/crest.php', "<?php\n\nreturn ['flavor' => 'cli'];\n");

        $status = $this->runCommand([]);

        $this->assertSame(0, $status);
        $this->assertFileExists(StubPaths::overridePath($this->root, 'cli/task'));
        $this->assertFileExists(StubPaths::overridePath($this->root, 'shared/command'));
        $this->assertFileExists(StubPaths::overridePath($this->root, 'shared/model'));
        $this->assertFileExists(StubPaths::overridePath($this->root, 'shared/model-base'));
        $this->assertFileExists(StubPaths::overridePath($this->root, 'shared/provider'));
        $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, 'cli/fragment-guidance-task'));
    }

    public function testAFileOfTwoNamesIsPublishedOneTime(): void
    {
        $status = $this->handleDirectly(new PublishCommand($this->twoNamesPackage()), ['--directory', $this->root]);

        $stdout = $this->readStdout();

        $this->assertSame(0, $status, $this->readStderr());
        $this->assertSame(1, substr_count($stdout, 'Published '));
        $this->assertStringContainsString(
            'Published ' . StubPaths::overridePath($this->root, 'shared/register'),
            $stdout
        );
    }

    public function testAFlavorForAnArtifactStubIsRejected(): void
    {
        $status = $this->runCommand(['action', '--flavor', 'mvc']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            '--flavor is only for a project stub; in a project, the flavor comes from crest.php',
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/resources/stubs');
    }

    public function testAFlavorOptionDoesNotReadCrestPhp(): void
    {
        $this->writeCrestPhp("['flavor' => 'api']");

        $status = $this->runCommand(['project-front', '--flavor', 'mvc']);

        $this->assertSame(0, $status, $this->readStderr());
        $this->assertFileExists(StubPaths::overridePath($this->root, 'mvc/project-front'));
    }

    public function testAFlavorWithNoNameIsRejected(): void
    {
        $status = $this->runCommand(['--flavor', 'mvc']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            '--flavor is only for a project stub; in a project, the flavor comes from crest.php',
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/resources/stubs');
    }

    public function testAModelStubGoesToTheSharedFolderAndAnOlderMvcCopyStillWins(): void
    {
        // A project that published model.stub before it moved to the shared
        // folder has a copy in mvc/. That copy wins, and the note tells the
        // user.
        file_put_contents($this->root . '/crest.php', "<?php\n\nreturn ['flavor' => 'mvc'];\n");
        mkdir($this->root . '/resources/stubs/mvc', 0o775, true);
        file_put_contents(StubPaths::overridePath($this->root, 'mvc/model'), 'old copy');

        $status = $this->runCommand(['model']);

        $stdout = $this->readStdout();

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            'Published ' . StubPaths::overridePath($this->root, 'shared/model'),
            $stdout
        );
        $this->assertStringContainsString(
            'Note: crest uses ' . StubPaths::overridePath($this->root, 'mvc/model')
            . ', because the flavor folder comes first',
            $stdout
        );
    }

    public function testAModelStubIsNotPackagedForAnAdrProject(): void
    {
        // The package has model.stub in shared/, but the list of adr does not
        // name it: an ADR project has no make:model.
        $status = $this->runCommand(['model']);

        $this->assertSame(1, $status);
        $this->assertSame("crest: stub 'adr/model' is not packaged" . PHP_EOL, $this->readStderr());
        $this->assertDirectoryDoesNotExist($this->root . '/resources/stubs');
    }

    public function testAnAdrCopyUnderTheOtherNameGetsANote(): void
    {
        // The file is in the flavor folder too, but a copy that a team
        // published with 2.0 under the other name wins for that name.
        mkdir($this->root . '/resources/stubs/adr', 0o775, true);
        file_put_contents(StubPaths::overridePath($this->root, 'adr/fragment-guidance-database'), 'old copy');

        $status = $this->runCommand(['fragment-guidance-provider']);

        $stdout = $this->readStdout();

        $this->assertSame(0, $status, $this->readStderr());
        $this->assertStringContainsString(
            'Published ' . StubPaths::overridePath($this->root, 'adr/fragment-guidance-register'),
            $stdout
        );
        $this->assertStringContainsString(
            'Note: crest uses ' . StubPaths::overridePath($this->root, 'adr/fragment-guidance-database'),
            $stdout
        );
    }

    public function testAnAlreadyPublishedStubIsSkippedNotOverwritten(): void
    {
        $this->runCommand(['action']);

        $published = StubPaths::overridePath($this->root, 'adr/action');
        file_put_contents($published, 'edited');

        $status = $this->runCommand(['action']);

        // Exit 0, not 1: nothing failed. Clobbering an edited stub is what would
        // be the failure.
        $this->assertSame(0, $status);
        $this->assertSame('edited', (string) file_get_contents($published));
        $this->assertStringContainsString(
            'Skipped ' . $published . '; it exists already, pass --force to overwrite',
            $this->readStdout()
        );
        // The note is only for a shared copy. A flavor copy is the one that
        // the lookup uses.
        $this->assertStringNotContainsString('Note:', $this->readStdout());
    }

    public function testAnMvcProjectPublishesItsStubsAndTheSharedStubs(): void
    {
        // A fragment is published by name only, also the guidance of
        // make:controller.
        file_put_contents($this->root . '/crest.php', "<?php\n\nreturn ['flavor' => 'mvc'];\n");

        $status = $this->runCommand([]);

        $this->assertSame(0, $status);
        $this->assertFileExists(StubPaths::overridePath($this->root, 'mvc/controller'));
        $this->assertFileExists(StubPaths::overridePath($this->root, 'mvc/controller-base'));
        $this->assertFileExists(StubPaths::overridePath($this->root, 'mvc/scaffold-controller'));
        $this->assertFileExists(StubPaths::overridePath($this->root, 'mvc/scaffold-form-base'));
        $this->assertFileExists(StubPaths::overridePath($this->root, 'mvc/scaffold-view-index'));
        $this->assertFileExists(StubPaths::overridePath($this->root, 'shared/command'));
        $this->assertFileDoesNotExist(
            StubPaths::overridePath($this->root, 'mvc/fragment-guidance-controller')
        );
        $this->assertFileDoesNotExist(
            StubPaths::overridePath($this->root, 'mvc/fragment-guidance-scaffold')
        );
    }

    public function testAnUnknownFlavorForAnArtifactStubIsUnknown(): void
    {
        // The rules of the command check the value first.
        $status = $this->runCommand(['action', '--flavor', 'api']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("unknown flavor 'api'; expected mvc, adr, cli or micro", $this->readStderr());
        $this->assertDirectoryDoesNotExist($this->root . '/resources/stubs');
    }

    public function testAnUnknownFlavorForAProjectStubIsRejected(): void
    {
        $status = $this->runCommand(['project-front', '--flavor', 'api']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("unknown flavor 'api'; expected mvc, adr, cli or micro", $this->readStderr());
        $this->assertDirectoryDoesNotExist($this->root . '/resources/stubs');
    }

    public function testAnUnknownFlavorInCrestPhpStopsAProjectStub(): void
    {
        $this->writeCrestPhp("['flavor' => 'api']");

        $status = $this->runCommand(['project-front']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("unknown flavor 'api'", $this->readStderr());
        $this->assertDirectoryDoesNotExist($this->root . '/resources/stubs');
    }

    public function testAPathNameIsRejectedBeforeTheListsAreRead(): void
    {
        // A broken list does not hide the error of the name.
        $package = $this->root . '/package';

        mkdir($package);
        file_put_contents($package . '/' . Catalog::FILE, "<?php\n\nreturn 'broken';\n");

        $this->expectException(NotAStubName::class);

        $this->handleDirectly(new PublishCommand($package), ['../x', '--directory', $this->root]);
    }

    public function testAProjectStubFlavorIgnoresTheCase(): void
    {
        $status = $this->runCommand(['project-front', '--flavor', 'ADR']);

        $this->assertSame(0, $status);
        $this->assertFileExists($this->root . '/resources/stubs/adr/project-front.stub');
    }

    public function testAProjectStubGoesIntoTheDirectoryOptionAndNotAParentProject(): void
    {
        // `new --directory work` reads the overrides from work/. A crest.php
        // above it must not take the stub somewhere else, and must not give
        // its flavor.
        file_put_contents($this->root . '/crest.php', "<?php\n\nreturn ['flavor' => 'adr'];\n");
        mkdir($this->root . '/work');

        $status = $this->runThroughKernel(
            'stub:publish',
            PublishCommand::class,
            ['project-front', '--directory', $this->root . '/work']
        );

        $this->assertSame(0, $status);
        $this->assertFileExists(StubPaths::overridePath($this->root . '/work', 'mvc/project-front'));
        $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, 'mvc/project-front'));
    }

    public function testAProjectStubGoesIntoTheWorkingDirectoryAndNotAParentProject(): void
    {
        // `new` with no --directory reads the overrides from the working
        // directory. A crest.php above it gives no flavor.
        // endScratchProject() restores the working directory.
        file_put_contents($this->root . '/crest.php', "<?php\n\nreturn ['flavor' => 'adr'];\n");
        mkdir($this->root . '/work');
        chdir($this->root . '/work');

        $status = $this->runThroughKernel('stub:publish', PublishCommand::class, ['project-front']);

        $this->assertSame(0, $status);
        $this->assertFileExists(StubPaths::overridePath($this->root . '/work', 'mvc/project-front'));
        $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, 'mvc/project-front'));
    }

    public function testAProjectStubInAFolderWithNoCrestPhpGoesIntoTheMvcFolder(): void
    {
        unlink($this->root . '/crest.php');

        $status = $this->runCommand(['project-front']);

        $this->assertSame(0, $status);
        $this->assertFileExists($this->root . '/resources/stubs/mvc/project-front.stub');
    }

    /**
     * @dataProvider flavors
     */
    public function testAProjectStubInAProjectGoesWhereTheProjectReadsIt(string $flavor): void
    {
        // make:database and init --database read project-provider-db from the
        // project root, with the flavor of crest.php (#187).
        $this->writeCrestPhp("['flavor' => '" . $flavor . "']");

        $status = $this->runCommand(['project-provider-db']);

        $this->assertSame(0, $status, $this->readStderr());

        $published = StubPaths::overridePath(
            $this->root,
            (string) (new Catalog(Paths::stubs()))->list($flavor)->entry('project-provider-db')
        );

        $this->assertFileExists($published);
        $this->assertSame($published, (new Stub(Paths::stubs(), $flavor, $this->root))->resolve('project-provider-db'));
    }

    public function testAProjectStubMayBePublishedByName(): void
    {
        // The flavor of the crest.php of setUp().
        $status = $this->runCommand(['project-front']);

        $this->assertSame(0, $status);
        $this->assertFileExists(StubPaths::overridePath($this->root, 'adr/project-front'));
    }

    public function testAProjectStubNeedsNoProjectConfiguration(): void
    {
        // The directory that `new` runs in is not a project.
        unlink($this->root . '/composer.json');
        unlink($this->root . '/crest.php');

        $status = $this->runCommand(['project-front']);

        $this->assertSame(0, $status);
        $this->assertFileExists(StubPaths::overridePath($this->root, 'mvc/project-front'));
    }

    public function testAProjectStubOfTheCliFlavorGoesIntoTheCliFolder(): void
    {
        // The CLI part of a shared stub: only the list of CLI names it.
        $status = $this->runCommand(['project-compose-ports', '--flavor', 'cli']);

        $this->assertSame(0, $status);
        $this->assertSame(
            (string) file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'cli/project-compose-ports')),
            (string) file_get_contents(StubPaths::overridePath($this->root, 'cli/project-compose-ports'))
        );
        $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, 'shared/project-compose-ports'));
    }

    public function testAProjectStubOfTheMicroFlavorGoesIntoTheMicroFolder(): void
    {
        $status = $this->runCommand(['project-front', '--flavor', 'micro']);

        $this->assertSame(0, $status, $this->readStderr());
        $this->assertSame(
            (string) file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'micro/project-front')),
            (string) file_get_contents(StubPaths::overridePath($this->root, 'micro/project-front'))
        );
    }

    public function testAProjectStubOfTheMvcFlavorGoesIntoTheMvcFolder(): void
    {
        $status = $this->runCommand(['project-front', '--flavor', 'mvc']);

        $this->assertSame(0, $status);
        $this->assertSame(
            (string) file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'mvc/project-front')),
            (string) file_get_contents(StubPaths::overridePath($this->root, 'mvc/project-front'))
        );
        $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, 'adr/project-front'));
    }

    public function testAProjectStubThatNoFlavorHasGetsNoHint(): void
    {
        $status = $this->runCommand(['project-nope']);

        $this->assertSame(1, $status);
        $this->assertSame("crest: stub 'adr/project-nope' is not packaged" . PHP_EOL, $this->readStderr());
    }

    public function testAProjectStubThatTheFlavorDoesNotHaveIsNotPackaged(): void
    {
        // Only mvc has the views. The flavor of a project stub comes from
        // --flavor, so the error names the option.
        $status = $this->runCommand(['project-phtml-layout', '--flavor', 'adr']);

        $this->assertSame(1, $status);
        $this->assertSame(
            "crest: stub 'adr/project-phtml-layout' is not packaged; the mvc flavor has it: pass --flavor=mvc"
            . PHP_EOL,
            $this->readStderr()
        );
    }

    public function testAProviderCopyFrom20UnderTheOtherNameGetsANote(): void
    {
        // The two names of the database provider share the file (#187), so a
        // publish of one name names an old copy of the other.
        mkdir($this->root . '/resources/stubs/mvc', 0o775, true);
        file_put_contents(StubPaths::overridePath($this->root, 'mvc/project-provider-db-sqlite'), 'old copy');

        $status = $this->runCommand(['project-provider-db', '--flavor', 'mvc']);

        $stdout = $this->readStdout();

        $this->assertSame(0, $status, $this->readStderr());
        $this->assertStringContainsString(
            'Published ' . StubPaths::overridePath($this->root, 'shared/project-provider-database'),
            $stdout
        );
        $this->assertStringContainsString(
            'Note: crest uses ' . StubPaths::overridePath($this->root, 'mvc/project-provider-db-sqlite'),
            $stdout
        );
    }

    public function testAPublishedSharedStubChangesTheOutputOfMakeCommand(): void
    {
        $this->runCommand(['command']);

        file_put_contents(
            StubPaths::overridePath($this->root, 'shared/command'),
            "<?php\n// edited {{ class }}\n"
        );

        $status = $this->runProjectCommand('make:command', CommandCommand::class, ['Greet']);

        $this->assertSame(0, $status);
        $this->assertSame(
            "<?php\n// edited GreetCommand\n",
            (string) file_get_contents($this->root . '/src/Command/GreetCommand.php')
        );
    }

    public function testAPublishedStubIsAByteForByteCopy(): void
    {
        $this->runCommand(['action']);

        $this->assertSame(
            (string) file_get_contents(Paths::stubs() . '/adr/action.stub'),
            (string) file_get_contents(
                StubPaths::overridePath($this->root, 'adr/action')
            )
        );
    }

    public function testAPublishedStubLandsWhereResolutionLooksForIt(): void
    {
        // The point of the whole command: an edited copy has to win. If publish
        // and resolve ever disagreed about the layout this would still pass file
        // checks while doing nothing useful.
        $this->runCommand(['action']);

        $published = StubPaths::overridePath($this->root, 'adr/action');
        file_put_contents($published, 'edited');

        $stub = new Stub(Paths::stubs(), 'adr', $this->root);

        $this->assertSame($published, $stub->resolve('action'));
        $this->assertSame('edited', $stub->render('action', []));
    }

    public function testAReadmeCopyFrom20GetsANote(): void
    {
        // All flavors share the README (#187). A copy that a team published
        // with 2.0 is in the folder of its flavor, and it still wins.
        mkdir($this->root . '/resources/stubs/mvc', 0o775, true);
        file_put_contents(StubPaths::overridePath($this->root, 'mvc/project-readme'), 'old copy');

        $status = $this->runCommand(['project-readme', '--flavor', 'mvc']);

        $stdout = $this->readStdout();

        $this->assertSame(0, $status, $this->readStderr());
        $this->assertStringContainsString(
            'Published ' . StubPaths::overridePath($this->root, 'shared/project-readme'),
            $stdout
        );
        $this->assertStringContainsString(
            'Note: crest uses ' . StubPaths::overridePath($this->root, 'mvc/project-readme'),
            $stdout
        );
    }

    public function testASharedCopyNamesTheFlavorCopyThatWins(): void
    {
        // A project that published command.stub before it moved to the shared
        // folder has a copy in adr/. That copy wins, so an edit of the new
        // shared copy has no effect. The note tells the user.
        mkdir($this->root . '/resources/stubs/adr', 0o775, true);
        file_put_contents(StubPaths::overridePath($this->root, 'adr/command'), 'old copy');

        $status = $this->runCommand(['command']);

        $stdout = $this->readStdout();

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            'Published ' . StubPaths::overridePath($this->root, 'shared/command'),
            $stdout
        );
        $this->assertStringContainsString(
            'Note: crest uses ' . StubPaths::overridePath($this->root, 'adr/command')
            . ', because the flavor folder comes first',
            $stdout
        );
    }

    public function testASharedFragmentMayBePublishedByName(): void
    {
        $status = $this->runCommand(['fragment-guidance-command']);

        $this->assertSame(0, $status);
        $this->assertFileExists(StubPaths::overridePath($this->root, 'shared/fragment-guidance-command'));
    }

    public function testASharedProjectStubGoesIntoTheSharedFolder(): void
    {
        // The compose file is the same in each flavor, so its stub is shared.
        $status = $this->runCommand(['project-compose']);

        $this->assertSame(0, $status);
        $this->assertFileExists(StubPaths::overridePath($this->root, 'shared/project-compose'));
        $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, 'adr/project-compose'));
    }

    public function testASharedProjectStubOfTheCliFlavorGoesIntoTheSharedFolder(): void
    {
        $status = $this->runCommand(['project-compose', '--flavor', 'cli']);

        $this->assertSame(0, $status);
        $this->assertSame(
            (string) file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'shared/project-compose')),
            (string) file_get_contents(StubPaths::overridePath($this->root, 'shared/project-compose'))
        );
        $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, 'cli/project-compose'));
    }

    public function testASharedStubIsPublishedByNameIntoTheSharedFolder(): void
    {
        $status = $this->runCommand(['command']);

        $this->assertSame(0, $status);
        $this->assertFileExists(StubPaths::overridePath($this->root, 'shared/command'));
        $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, 'adr/command'));
        $this->assertStringNotContainsString('Note:', $this->readStdout());
    }

    public function testASharedStubIsSkippedNotOverwritten(): void
    {
        file_put_contents($this->root . '/crest.php', "<?php\n\nreturn ['flavor' => 'mvc'];\n");

        $this->runCommand([]);

        $published = StubPaths::overridePath($this->root, 'shared/command');
        file_put_contents($published, 'edited');

        $status = $this->runCommand([]);

        $this->assertSame(0, $status);
        $this->assertSame('edited', (string) file_get_contents($published));
        $this->assertStringContainsString(
            'Skipped ' . $published . '; it exists already, pass --force to overwrite',
            $this->readStdout()
        );
    }

    public function testASingleStubMayBePublishedOnItsOwn(): void
    {
        $status = $this->runCommand(['action']);

        $this->assertSame(0, $status);
        $this->assertFileExists(StubPaths::overridePath($this->root, 'adr/action'));
        $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, 'adr/responder'));
    }

    public function testASkippedSharedCopyAlsoNamesTheFlavorCopyThatWins(): void
    {
        mkdir($this->root . '/resources/stubs/adr', 0o775, true);
        mkdir($this->root . '/resources/stubs/shared', 0o775, true);
        file_put_contents(StubPaths::overridePath($this->root, 'adr/command'), 'old copy');
        file_put_contents(StubPaths::overridePath($this->root, 'shared/command'), 'shared copy');

        $status = $this->runCommand(['command']);

        $stdout = $this->readStdout();

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            'Skipped ' . StubPaths::overridePath($this->root, 'shared/command'),
            $stdout
        );
        $this->assertStringContainsString(
            'Note: crest uses ' . StubPaths::overridePath($this->root, 'adr/command')
            . ', because the flavor folder comes first',
            $stdout
        );
    }

    public function testAStubNameThatIsAPathIsRejected(): void
    {
        // Without the guard this resolves through is_file() and copies a file in
        // from outside the package. No privilege is crossed - it is the
        // developer's own machine - but "is not packaged" would be a lie about
        // what went wrong.
        $status = $this->runCommand(['../../../etc/passwd']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            "'../../../etc/passwd' is not a stub name",
            $this->readStderr()
        );
    }

    public function testAStubNameWithATrailingNewlineIsRejected(): void
    {
        $status = $this->runCommand(["action\n"]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("'action" . PHP_EOL . "' is not a stub name", $this->readStderr());
    }

    public function testAStubOfAnotherFlavorIsNotPackagedForThisOne(): void
    {
        // action is an ADR stub. An MVC project must not get a copy of it.
        // The flavor comes from crest.php, so the error has no --flavor hint.
        file_put_contents($this->root . '/crest.php', "<?php\n\nreturn ['flavor' => 'mvc'];\n");

        $status = $this->runCommand(['action']);

        $this->assertSame(1, $status);
        $this->assertSame("crest: stub 'mvc/action' is not packaged" . PHP_EOL, $this->readStderr());
    }

    public function testAStubThatIsNotPackagedIsReported(): void
    {
        $status = $this->runCommand(['nope']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("stub 'adr/nope' is not packaged", $this->readStderr());
    }

    public function testAWebStubIsNotPackagedForTheCliFlavor(): void
    {
        // A CLI project has no web server, so the list of cli does not name
        // the web files. The error names a flavor that has the stub.
        $status = $this->runCommand(['project-index', '--flavor', 'cli']);

        $this->assertSame(1, $status);
        $this->assertSame(
            "crest: stub 'cli/project-index' is not packaged; the mvc flavor has it: pass --flavor=mvc" . PHP_EOL,
            $this->readStderr()
        );
    }

    public function testDefinitionNamesItselfStubPublish(): void
    {
        $this->assertSame('stub:publish', (new PublishCommand())->define()->getName());
    }

    public function testEachNameOfTheFileGetsItsNote(): void
    {
        // A copy in the flavor folder wins for its own name, so an edit of
        // the shared copy has no effect for that name.
        mkdir($this->root . '/resources/stubs/adr', 0o775, true);
        file_put_contents(StubPaths::overridePath($this->root, 'adr/database'), 'old copy');
        file_put_contents(StubPaths::overridePath($this->root, 'adr/provider'), 'old copy');

        $status = $this->handleDirectly(
            new PublishCommand($this->twoNamesPackage()),
            ['database', '--directory', $this->root]
        );

        $stdout = $this->readStdout();

        $this->assertSame(0, $status, $this->readStderr());
        $this->assertStringContainsString(
            'Published ' . StubPaths::overridePath($this->root, 'shared/register'),
            $stdout
        );
        $this->assertStringContainsString(
            'Note: crest uses ' . StubPaths::overridePath($this->root, 'adr/database'),
            $stdout
        );
        $this->assertStringContainsString(
            'Note: crest uses ' . StubPaths::overridePath($this->root, 'adr/provider'),
            $stdout
        );
    }

    /**
     * @dataProvider flavors
     */
    public function testEachPublishedStubIsTheStubThatTheLookupReads(string $flavor): void
    {
        // The promise of the command: an edit of a published copy changes the
        // output. Asserted through the lookup itself, not through a path that
        // the test makes.
        $this->writeCrestPhp("['flavor' => '" . $flavor . "']");

        $this->assertSame(0, $this->runCommand([]), $this->readStderr());

        $entries = $this->listedStubs($flavor);
        $stub    = new Stub(Paths::stubs(), $flavor, $this->root);

        foreach ($entries as $entry) {
            $this->assertSame(
                StubPaths::overridePath($this->root, $entry),
                $stub->resolve(basename($entry)),
                $flavor . ': ' . $entry
            );
        }

        // The publish writes no other file: the lookup does not read a copy
        // of a stub that the list of the flavor does not name.
        $prefix = $this->root . '/resources/stubs/';
        $files  = [];

        /** @var SplFileInfo $file */
        foreach (
            new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($prefix, FilesystemIterator::SKIP_DOTS)
            ) as $file
        ) {
            // The names with '/' on each OS.
            $files[] = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($prefix)));
        }

        $expected = array_map(static fn (string $entry): string => $entry . '.stub', $entries);

        sort($files);
        sort($expected);

        $this->assertSame($expected, $files, $flavor);
    }

    public function testEveryPackagedAdrStubIsPublished(): void
    {
        // Asserted against the list of adr in flavors.php, not a list in this
        // test, so a stub added later is covered without touching this test - and a
        // stub that stops being published fails it.
        $status = $this->runCommand([]);

        $this->assertSame(0, $status);

        foreach ($this->listedStubs('adr') as $entry) {
            $this->assertFileExists(StubPaths::overridePath($this->root, $entry));
        }
    }

    public function testForceOverwritesAPublishedStub(): void
    {
        $this->runCommand(['action']);

        $published = StubPaths::overridePath($this->root, 'adr/action');
        file_put_contents($published, 'edited');

        $status = $this->runCommand(['action', '--force']);

        $this->assertSame(0, $status);
        $this->assertSame(
            (string) file_get_contents(Paths::stubs() . '/adr/action.stub'),
            (string) file_get_contents($published)
        );
    }

    public function testFragmentStubsAreNotPublishedInBulk(): void
    {
        // A fragment holds a piece of the framework API or guidance text. A
        // publish with no name must not freeze copies of them in a project
        // without notice. A publish by name still copies one.
        $fragments = [];

        foreach ((new Catalog(Paths::stubs()))->list('adr')->entries() as $entry) {
            if (true === str_starts_with(basename($entry), Stub::FRAGMENT_PREFIX)) {
                $fragments[] = $entry;
            }
        }

        $this->assertContains('shared/fragment-guidance-command', $fragments);

        $this->runCommand([]);

        foreach ($fragments as $entry) {
            $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, $entry));
        }
    }

    public function testProjectStubsAreNotPublishedInBulk(): void
    {
        // They have an effect only in the directory that `crest new` puts the
        // project into. In a project they do nothing. The shared ones too.
        $projectStubs = [];

        foreach ((new Catalog(Paths::stubs()))->list('adr')->entries() as $entry) {
            if (true === str_starts_with(basename($entry), Stub::PROJECT_PREFIX)) {
                $projectStubs[] = $entry;
            }
        }

        $this->assertContains('shared/project-compose', $projectStubs);

        $this->runCommand([]);

        foreach ($projectStubs as $entry) {
            $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, $entry));
        }
    }

    public function testPublishedPathsAreReported(): void
    {
        $this->runCommand(['action']);

        $this->assertStringContainsString(
            'Published ' . StubPaths::overridePath($this->root, 'adr/action'),
            $this->readStdout()
        );
    }

    public function testPublishingAllInAnAdrProjectLeavesOutTheModelStubs(): void
    {
        // The list of adr does not name them: an ADR project has no make:model.
        $status = $this->runCommand([]);

        $this->assertSame(0, $status);
        $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, 'shared/model'));
        $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, 'shared/model-base'));
        $this->assertFileExists(StubPaths::overridePath($this->root, 'adr/provider'));
    }

    public function testPublishingContinuesPastAStubTheProjectAlreadyHas(): void
    {
        // A skipped stub must not end the run. `action-view` sorts before
        // `action`, so with the loop breaking instead of continuing everything
        // from `middleware` onwards would silently never be published.
        $this->runCommand(['action']);

        $this->runCommand([]);

        foreach ($this->listedStubs('adr') as $entry) {
            $this->assertFileExists(StubPaths::overridePath($this->root, $entry));
        }
    }

    public function testStubsArePublishedInByteOrderOnEveryMachine(): void
    {
        // The copies print in the byte order of their files: `action-view.stub`
        // comes before `action.stub`. The listing is the same on every machine.
        $this->runCommand([]);

        // The folder and the whole file name: without `.stub`, `action` sorts
        // before `action-view` in byte order too, and the test would prove
        // nothing. The ADR stubs come first, then the shared ones. On Windows
        // a line ends with \r\n.
        preg_match_all('#/((?:adr|shared)/[a-z-]+\.stub)\r?$#m', $this->readStdout(), $matches);

        $published = $matches[1];
        $sorted    = $published;
        sort($sorted);

        $this->assertNotEmpty($published);
        $this->assertSame($sorted, $published);
    }

    public function testTheNoteForASharedProjectStubUsesTheFlavorOption(): void
    {
        // For an MVC project, a copy in the mvc folder wins over the shared
        // copy, so the note names it.
        $winner = StubPaths::overridePath($this->root, 'mvc/project-compose');

        mkdir(dirname($winner), 0o775, true);
        file_put_contents($winner, 'old copy');

        $status = $this->runCommand(['project-compose', '--flavor', 'mvc']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            'Note: crest uses ' . $winner . ', because the flavor folder comes first',
            $this->readStdout()
        );
    }

    public function testTheSharedStubsArePublishedLast(): void
    {
        // A folder whose name sorts after "shared" still comes before it.
        $package = $this->root . '/package';

        foreach (['adr', 'shared', 'tasks'] as $folder) {
            mkdir($package . '/' . $folder, 0777, true);
        }

        file_put_contents($package . '/adr/action.stub', '');
        file_put_contents($package . '/shared/model.stub', '');
        file_put_contents($package . '/tasks/task.stub', '');
        $this->writeStubLists($package, ['adr' => ['adr/action', 'shared/model', 'tasks/task']]);

        $status = $this->handleDirectly(new PublishCommand($package), ['--directory', $this->root]);

        $this->assertSame(0, $status, $this->readStderr());

        // On Windows a line ends with \r\n.
        preg_match_all('#/resources/stubs/([a-z]+/[a-z]+\.stub)\r?$#m', $this->readStdout(), $matches);

        $this->assertSame(['adr/action.stub', 'tasks/task.stub', 'shared/model.stub'], $matches[1]);
    }

    public function testTheUrlProviderOfAnMvcProjectGoesIntoTheSharedFolder(): void
    {
        // MVC and Micro share the url provider (#17).
        $status = $this->runCommand(['project-provider-url', '--flavor', 'mvc']);

        $this->assertSame(0, $status, $this->readStderr());
        $this->assertSame(
            (string) file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'shared/project-provider-url')),
            (string) file_get_contents(StubPaths::overridePath($this->root, 'shared/project-provider-url'))
        );
        $this->assertFileDoesNotExist(StubPaths::overridePath($this->root, 'mvc/project-provider-url'));
    }

    /**
     * The stubs that a publish with no name copies: each entry of the list of
     * the flavor, except the project stubs and the fragment stubs.
     *
     * @return list<string>
     */
    private function listedStubs(string $flavor): array
    {
        $stubs = [];

        foreach ((new Catalog(Paths::stubs()))->list($flavor)->entries() as $entry) {
            $name = basename($entry);

            if (
                true === str_starts_with($name, Stub::PROJECT_PREFIX)
                || true === str_starts_with($name, Stub::FRAGMENT_PREFIX)
            ) {
                continue;
            }

            $stubs[] = $entry;
        }

        return $stubs;
    }

    /**
     * @param list<string> $arguments
     */
    private function runCommand(array $arguments): int
    {
        return $this->runProjectCommand('stub:publish', PublishCommand::class, $arguments);
    }

    /**
     * A packaged stubs folder whose list of adr gives the file shared/register
     * for two names.
     */
    private function twoNamesPackage(): string
    {
        $package = $this->root . '/package';

        mkdir($package . '/shared', 0777, true);
        file_put_contents($package . '/shared/register.stub', '');
        $this->writeStubLists($package, ['adr' => ['shared/register' => ['database', 'provider']]]);

        return $package;
    }
}
