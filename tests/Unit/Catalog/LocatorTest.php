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

namespace Crest\Tests\Unit\Catalog;

use Crest\Catalog\Exceptions\FlavorNotListed;
use Crest\Catalog\Locator;
use Crest\Tests\Support\ScratchDirectory;
use Crest\Tests\Support\WritesStubLists;
use PHPUnit\Framework\TestCase;

use function file_put_contents;

/**
 * The three places of the lookup, in their order: the project folder of the
 * flavor, the project copy of the file of the list, the file in the package.
 * Each path is compared with a literal string.
 */
final class LocatorTest extends TestCase
{
    use ScratchDirectory;
    use WritesStubLists;

    protected function setUp(): void
    {
        $this->makeScratchDirectory(
            'locator',
            'packaged/adr',
            'packaged/cli',
            'packaged/shared',
            'project/resources/stubs/adr',
            'project/resources/stubs/shared'
        );

        $this->writeStubLists($this->packaged(), [
            'adr' => ['adr/action', 'shared/command'],
            'cli' => ['cli/compose', 'shared/command'],
        ]);
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    public function testACopyUnderOneNameIsNotReadForTheOtherName(): void
    {
        // Step 1 reads the name. A copy under one name, for example one that
        // a team published with 2.0, is not the text of the other name.
        $this->twoNamesOneFile();
        $this->write($this->copies() . '/adr/provider.stub');

        $locator = new Locator($this->packaged(), 'adr', $this->project());

        $this->assertSame($this->copies() . '/adr/provider.stub', $locator->find('provider'));
        $this->assertSame($this->packaged() . '/adr/register.stub', $locator->find('database'));
    }

    public function testAFlavorWithNoListStops(): void
    {
        $this->expectException(FlavorNotListed::class);
        $this->expectExceptionMessage("no stub list for the flavor 'mvc'");

        (new Locator($this->packaged(), 'mvc', $this->project()))->find('command');
    }

    public function testAListedFileThatThePackageDoesNotHaveIsNotFound(): void
    {
        $this->assertNull((new Locator($this->packaged(), 'adr', $this->project()))->find('action'));
    }

    public function testANameThatTheListDoesNotHaveIsNotFound(): void
    {
        // The package and the project have the file, but the list of the
        // flavor does not name it: the flavor does not use the stub.
        $this->write($this->packaged() . '/shared/model.stub');
        $this->write($this->copies() . '/shared/model.stub');

        $this->assertNull((new Locator($this->packaged(), 'adr', $this->project()))->find('model'));
    }

    public function testAProjectCanAddAStubInTheFolderOfItsFlavor(): void
    {
        // Only this flavor reads this folder, so the stub cannot reach
        // another flavor.
        $this->write($this->copies() . '/adr/only-here.stub');

        $this->assertSame(
            $this->copies() . '/adr/only-here.stub',
            (new Locator($this->packaged(), 'adr', $this->project()))->find('only-here')
        );
    }

    public function testAProjectCopyOfTheFileIsReadForEachName(): void
    {
        $this->twoNamesOneFile();
        $this->write($this->copies() . '/adr/register.stub');

        $locator = new Locator($this->packaged(), 'adr', $this->project());

        $this->assertSame($this->copies() . '/adr/register.stub', $locator->find('database'));
        $this->assertSame($this->copies() . '/adr/register.stub', $locator->find('provider'));
    }

    public function testAProjectCopyOfTheListedFileComesBeforeThePackage(): void
    {
        $this->write($this->copies() . '/shared/command.stub');
        $this->write($this->packaged() . '/shared/command.stub');

        $this->assertSame(
            $this->copies() . '/shared/command.stub',
            (new Locator($this->packaged(), 'adr', $this->project()))->find('command')
        );
    }

    public function testASharedCopyDoesNotReachAFlavorWithItsOwnFile(): void
    {
        // The list of cli names cli/compose, so a shared copy of the project
        // (for example one published for another flavor) is not its text.
        $this->write($this->copies() . '/shared/compose.stub');
        $this->write($this->packaged() . '/cli/compose.stub');

        $this->assertSame(
            $this->packaged() . '/cli/compose.stub',
            (new Locator($this->packaged(), 'cli', $this->project()))->find('compose')
        );
    }

    public function testAStubThatNoListNamesIsNotReadFromTheSharedFolder(): void
    {
        $this->write($this->copies() . '/shared/only-here.stub');

        $this->assertNull((new Locator($this->packaged(), 'adr', $this->project()))->find('only-here'));
    }

    public function testATrailingSlashOfARootIsIgnored(): void
    {
        $locator = new Locator($this->packaged() . '/', 'adr', $this->project() . '/');

        $this->write($this->packaged() . '/adr/action.stub');

        $this->assertSame($this->packaged() . '/adr/action.stub', $locator->find('action'));

        $this->write($this->copies() . '/adr/action.stub');

        $this->assertSame($this->copies() . '/adr/action.stub', $locator->find('action'));
    }

    public function testTheListPicksThePackagedFile(): void
    {
        // No order of folders: the list of the flavor names the file.
        $this->write($this->packaged() . '/adr/command.stub');
        $this->write($this->packaged() . '/shared/command.stub');

        $this->assertSame(
            $this->packaged() . '/shared/command.stub',
            (new Locator($this->packaged(), 'adr', $this->project()))->find('command')
        );
    }

    public function testTheProjectFolderOfTheFlavorComesFirst(): void
    {
        // A copy that a team published with 2.0 in the folder of its flavor
        // still wins, also when the list names a shared file.
        $this->write($this->copies() . '/adr/command.stub');
        $this->write($this->copies() . '/shared/command.stub');
        $this->write($this->packaged() . '/shared/command.stub');

        $this->assertSame(
            $this->copies() . '/adr/command.stub',
            (new Locator($this->packaged(), 'adr', $this->project()))->find('command')
        );
    }

    public function testWithNoProjectRootOnlyThePackageIsRead(): void
    {
        $this->write($this->copies() . '/adr/command.stub');
        $this->write($this->packaged() . '/shared/command.stub');

        $this->assertSame(
            $this->packaged() . '/shared/command.stub',
            (new Locator($this->packaged(), 'adr'))->find('command')
        );
    }

    private function copies(): string
    {
        return $this->project() . '/resources/stubs';
    }

    private function packaged(): string
    {
        return $this->root . '/packaged';
    }

    private function project(): string
    {
        return $this->root . '/project';
    }

    /**
     * The list of adr gives the file adr/register for two names, and the
     * package has the file.
     */
    private function twoNamesOneFile(): void
    {
        $this->writeStubLists($this->packaged(), ['adr' => ['adr/register' => ['database', 'provider']]]);
        $this->write($this->packaged() . '/adr/register.stub');
    }

    private function write(string $path): void
    {
        file_put_contents($path, 'stub');
    }
}
