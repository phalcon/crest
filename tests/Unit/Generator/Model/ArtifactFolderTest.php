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

namespace Crest\Tests\Unit\Generator\Model;

use Crest\Generator\Model\ArtifactFolder;
use Crest\Generator\Model\ModuleLocation;
use Crest\Project\Config;
use Crest\Project\Exceptions\FolderNotInPsr4Map;
use Crest\Project\ProjectSelector;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

/**
 * The folder and the namespace of a kind of class: a path of the project,
 * or a folder of the module.
 */
final class ArtifactFolderTest extends TestCase
{
    use ScratchDirectory;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('artifact-folder');
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp("['flavor' => 'mvc']");
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    public function testOfGivesTheFolderAndTheNamespaceOfAModule(): void
    {
        $config = $this->config();
        $folder = new ArtifactFolder($config, ModuleLocation::of($config, 'admin'));

        $this->assertSame(
            [$this->root . '/src/Modules/Admin/Forms', 'App\\Modules\\Admin\\Forms'],
            $folder->of('form', ModuleLocation::FORMS)
        );
    }

    public function testOfGivesThePathAndTheNamespaceOfAKey(): void
    {
        $this->assertSame(
            [$this->root . '/src/Controllers', 'App\\Controllers'],
            (new ArtifactFolder($this->config(), null))->of('controller', ModuleLocation::CONTROLLERS)
        );
    }

    public function testOfStopsOnAPathThatNoPsr4EntryCovers(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc', 'paths' => ['form' => 'lib/Forms']]");

        $this->expectException(FolderNotInPsr4Map::class);
        $this->expectExceptionMessage("no psr-4 autoload entry covers 'lib/Forms'");

        (new ArtifactFolder($this->config(), null))->of('form', ModuleLocation::FORMS);
    }

    public function testPathGivesTheViewsOfTheProjectOrOfTheModule(): void
    {
        $config = $this->config();

        $this->assertSame(
            $this->root . '/themes/default',
            (new ArtifactFolder($config, null))->path('views', ModuleLocation::VIEWS)
        );
        $this->assertSame(
            $this->root . '/src/Modules/Admin/views',
            (new ArtifactFolder($config, ModuleLocation::of($config, 'admin')))->path('views', ModuleLocation::VIEWS)
        );
    }

    private function config(): Config
    {
        return Config::discover(new ProjectSelector($this->root));
    }
}
