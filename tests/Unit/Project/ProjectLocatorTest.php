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

namespace Crest\Tests\Unit\Project;

use Crest\Process\Exceptions\NotADirectory;
use Crest\Project\Exceptions\ConfigFileNotFound;
use Crest\Project\Exceptions\ConfigNotFound;
use Crest\Project\ProjectLocator;
use Crest\Project\ProjectSelector;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function chdir;
use function file_put_contents;
use function getcwd;
use function realpath;

final class ProjectLocatorTest extends TestCase
{
    use ScratchDirectory;

    private string $previousCwd = '';

    protected function setUp(): void
    {
        $this->makeScratchDirectory('locator', 'src/Action/Deep');
        $this->previousCwd = (string) getcwd();
    }

    protected function tearDown(): void
    {
        chdir($this->previousCwd);
        $this->removeScratchDirectory();
    }

    public function testFileGivesNullWithNoCrestPhp(): void
    {
        $this->assertNull(ProjectLocator::file(new ProjectSelector($this->root . '/src/Action/Deep')));
    }

    public function testFileGivesTheGivenConfigFile(): void
    {
        // The given file wins over the walk up from the directory.
        file_put_contents($this->root . '/crest.php', '<?php return [];');
        file_put_contents($this->root . '/src/other.php', '<?php return [];');

        $this->assertSame(
            $this->root . '/src/other.php',
            ProjectLocator::file(new ProjectSelector($this->root, $this->root . '/src/other.php'))
        );
    }

    public function testFileGivesTheNearestCrestPhp(): void
    {
        file_put_contents($this->root . '/crest.php', '<?php return [];');

        $this->assertSame(
            $this->root . '/crest.php',
            ProjectLocator::file(new ProjectSelector($this->root . '/src/Action/Deep'))
        );
    }

    public function testFileStopsWhenTheGivenConfigFileIsNotThere(): void
    {
        $this->expectException(ConfigFileNotFound::class);
        $this->expectExceptionMessage($this->root . '/nope.php was not found');

        ProjectLocator::file(new ProjectSelector(null, $this->root . '/nope.php'));
    }

    public function testFindsTheFileInTheStartingDirectory(): void
    {
        file_put_contents($this->root . '/crest.php', '<?php return [];');

        $this->assertSame($this->root . '/crest.php', ProjectLocator::locate($this->root));
    }

    public function testProjectIsNullWhenNoDirectoryHasAComposerJson(): void
    {
        // From the filesystem root: a walk from the scratch directory finds
        // the composer.json of this repository.
        $this->assertNull(ProjectLocator::project('/'));
    }

    public function testProjectIsTheNearestDirectoryWithAComposerJson(): void
    {
        file_put_contents($this->root . '/composer.json', '{}');
        file_put_contents($this->root . '/src/composer.json', '{}');

        $this->assertSame($this->root . '/src', ProjectLocator::project($this->root . '/src/Action/Deep'));
    }

    public function testProjectWalksUpToTheComposerJson(): void
    {
        file_put_contents($this->root . '/composer.json', '{}');

        $this->assertSame($this->root, ProjectLocator::project($this->root . '/src/Action/Deep'));
    }

    public function testRequiredStopsWithNoCrestPhp(): void
    {
        $this->expectException(ConfigNotFound::class);
        $this->expectExceptionMessage("no crest.php found; run 'crest init'");

        ProjectLocator::required(new ProjectSelector($this->root . '/src/Action/Deep'));
    }

    public function testReturnsNullOnceTheFilesystemRootIsPassed(): void
    {
        // Nothing is written, so the walk runs all the way to '/' and has to
        // stop there rather than looping forever.
        $this->assertNull(ProjectLocator::locate($this->root . '/src/Action/Deep'));
    }

    public function testStartIsTheWorkingDirectoryWhenEmpty(): void
    {
        chdir($this->root . '/src');

        $this->assertSame((string) realpath($this->root . '/src'), ProjectLocator::start(''));
    }

    public function testStartIsTheWorkingDirectoryWhenNull(): void
    {
        chdir($this->root . '/src');

        $this->assertSame((string) realpath($this->root . '/src'), ProjectLocator::start(null));
    }

    public function testStartRefusesAFile(): void
    {
        file_put_contents($this->root . '/file', '');

        $this->expectException(NotADirectory::class);
        $this->expectExceptionMessage($this->root . '/file is not a directory');

        ProjectLocator::start($this->root . '/file');
    }

    public function testStartRefusesAMissingDirectory(): void
    {
        $this->expectException(NotADirectory::class);
        $this->expectExceptionMessage('missing-folder is not a directory');

        ProjectLocator::start('missing-folder');
    }

    public function testStartResolvesARelativeDirectory(): void
    {
        // A walk from `..` as a string reaches `.`, the working directory.
        chdir($this->root . '/src/Action');

        $this->assertSame((string) realpath($this->root . '/src'), ProjectLocator::start('..'));
    }

    public function testWalksUpUntilItFindsTheFile(): void
    {
        // The whole point of the walk: crest has to work from anywhere inside
        // a project, not only from its root.
        file_put_contents($this->root . '/crest.php', '<?php return [];');

        $this->assertSame(
            $this->root . '/crest.php',
            ProjectLocator::locate($this->root . '/src/Action/Deep')
        );
    }
}
