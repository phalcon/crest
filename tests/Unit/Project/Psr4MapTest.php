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

use Crest\Project\Exceptions\NamespaceNotInPsr4Map;
use Crest\Project\Exceptions\NoUsablePsr4Entry;
use Crest\Project\Psr4Map;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function file_put_contents;

final class Psr4MapTest extends TestCase
{
    use ScratchDirectory;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('psr4-map', 'src');
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    public function testANamespaceOutsideThePsr4MapIsRefused(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);

        $this->expectException(NamespaceNotInPsr4Map::class);
        $this->expectExceptionMessage("'Shop' is not in the psr-4 map of composer.json");

        Psr4Map::of($this->root)->folderOf('Shop');
    }

    public function testANamespaceThatOnlyStartsLikeAPrefixIsRefused(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);

        // A prefix counts only as a whole segment: `Apple` is not under `App`.
        $this->expectException(NamespaceNotInPsr4Map::class);
        $this->expectExceptionMessage("'Apple' is not in the psr-4 map of composer.json");

        Psr4Map::of($this->root)->folderOf('Apple');
    }

    public function testASubNamespaceHasASubFolder(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);

        $this->assertSame('src/Api/V1', Psr4Map::of($this->root)->folderOf('App\\Api\\V1'));
    }

    public function testEntryOfGivesNullForAFolderOutsideTheMap(): void
    {
        $map = new Psr4Map($this->root, ['App\\' => 'src/']);

        $this->assertNull($map->entryOf('srcx/Action'));
        $this->assertNull($map->entryOf('lib'));
    }

    public function testEntryOfGivesTheLongestFolder(): void
    {
        // In both orders of composer.json.
        $first  = new Psr4Map($this->root, ['App\\' => 'src/', 'Lib\\' => 'src/my-lib/']);
        $second = new Psr4Map($this->root, ['Lib\\' => 'src/my-lib/', 'App\\' => 'src/']);

        $this->assertSame(['Lib', 'src/my-lib'], $first->entryOf('src/my-lib/Action'));
        $this->assertSame(['Lib', 'src/my-lib'], $second->entryOf('src/my-lib/Action'));
        $this->assertSame(['App', 'src'], $first->entryOf('src'));
    }

    public function testEntryOfKeepsTheFirstOfTwoEqualFolders(): void
    {
        $map = new Psr4Map($this->root, ['App\\' => 'src/', 'Shop\\' => 'src/']);

        $this->assertSame(['App', 'src'], $map->entryOf('src/Action'));
    }

    public function testFirstGivesTheFirstEntryWithAFolder(): void
    {
        $map = new Psr4Map($this->root, ['Ghost\\' => 'missing/', 'App\\' => 'src/']);

        $this->assertSame(['App', 'src'], $map->first());
    }

    public function testFirstNamesEachMissingFolder(): void
    {
        $map = new Psr4Map($this->root, ['Ghost\\' => 'missing/', 'Other\\' => 'lib']);

        $this->expectException(NoUsablePsr4Entry::class);
        $this->expectExceptionMessage(
            'no usable psr-4 autoload entry found in composer.json; '
            . "these psr-4 directories do not exist: 'missing', 'lib'"
        );

        $map->first();
    }

    public function testFirstStopsWithAnEmptyMap(): void
    {
        $map = new Psr4Map($this->root, []);

        $this->expectException(NoUsablePsr4Entry::class);
        $this->expectExceptionMessage(
            'no usable psr-4 autoload entry found in composer.json; add one, e.g. "App\\\\": "app/", '
            . "run 'composer dump-autoload', then run 'crest init'"
        );

        $map->first();
    }

    public function testFolderOfASubNamespace(): void
    {
        $map = new Psr4Map($this->root, ['App\\' => 'src/']);

        $this->assertSame('src/Api/V1', $map->folderOf('App\\Api\\V1'));
        $this->assertSame('src', $map->folderOf('App'));
    }

    public function testFolderOfStopsOutsideTheMap(): void
    {
        $map = new Psr4Map($this->root, ['App\\' => 'src/']);

        $this->expectException(NamespaceNotInPsr4Map::class);
        $this->expectExceptionMessage("'Shop' is not in the psr-4 map of composer.json");

        $map->folderOf('Shop');
    }

    public function testNamespaceOfAFolderWithAnEmptyPrefix(): void
    {
        $map = new Psr4Map($this->root, ['' => 'src/']);

        $this->assertSame('Action', $map->namespaceOf('src/Action'));
    }

    public function testOfReadsTheMapOfComposerJson(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);

        $this->assertSame(['App', 'src'], Psr4Map::of($this->root)->entryOf('src/Action'));
    }

    public function testTheFolderOfAListIsTheFirstFolder(): void
    {
        file_put_contents($this->root . '/composer.json', '{"autoload":{"psr-4":{"App\\\\":["src/","lib/"]}}}');

        $this->assertSame('src', Psr4Map::of($this->root)->folderOf('App'));
    }

    public function testTheFolderOfAPrefixIsItsTarget(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);

        $this->assertSame('src', Psr4Map::of($this->root)->folderOf('App'));
    }

    public function testTheLongestPrefixWins(): void
    {
        $this->writeComposerJson(['App\\' => 'src/', 'App\\Api\\' => 'api/']);

        $this->assertSame('api/V1', Psr4Map::of($this->root)->folderOf('App\\Api\\V1'));
        $this->assertSame('src/Web', Psr4Map::of($this->root)->folderOf('App\\Web'));
    }

    public function testTheNamespaceOfAFolder(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);

        $this->assertSame('App', Psr4Map::of($this->root)->namespaceOf('src'));
        $this->assertSame('App\\Action', Psr4Map::of($this->root)->namespaceOf('src/Action'));
        $this->assertSame('App\\Api\\V1', Psr4Map::of($this->root)->namespaceOf('src/Api/V1'));
        $this->assertNull(Psr4Map::of($this->root)->namespaceOf('srcx/Action'));
        $this->assertNull(Psr4Map::of($this->root)->namespaceOf('lib/Action'));
    }

    public function testTheNamespaceOfAFolderComesFromTheLongestPsr4Folder(): void
    {
        // In both orders of composer.json.
        $this->writeComposerJson(['App\\' => 'src/', 'Lib\\' => 'src/my-lib/']);

        $this->assertSame('Lib\\Action', Psr4Map::of($this->root)->namespaceOf('src/my-lib/Action'));

        $this->writeComposerJson(['Lib\\' => 'src/my-lib/', 'App\\' => 'src/']);

        $this->assertSame('Lib\\Action', Psr4Map::of($this->root)->namespaceOf('src/my-lib/Action'));
    }

    public function testTheNamespaceOfAFolderKeepsLookingAfterAShorterFolder(): void
    {
        $this->writeComposerJson([
            'Lib\\'  => 'src/my-lib/',
            'App\\'  => 'src/',
            'Deep\\' => 'src/my-lib/deep/',
        ]);

        $this->assertSame('Deep\\Action', Psr4Map::of($this->root)->namespaceOf('src/my-lib/deep/Action'));
    }

    public function testTheNamespaceOfAFolderKeepsTheFirstOfTwoEqualFolders(): void
    {
        // As Config::namespaceFor() does.
        $this->writeComposerJson(['App\\' => 'src/', 'Shop\\' => 'src/']);

        $this->assertSame('App\\Action', Psr4Map::of($this->root)->namespaceOf('src/Action'));
    }

    public function testTheNamespaceOfAFolderSkipsAFolderThatDoesNotCoverIt(): void
    {
        $this->writeComposerJson(['Lib\\' => 'lib/', 'App\\' => 'src/']);

        $this->assertSame('App\\Action', Psr4Map::of($this->root)->namespaceOf('src/Action'));
    }

    public function testTheNamespaceOfAFolderWithAnEmptyPrefix(): void
    {
        $this->writeComposerJson(['' => 'src/']);

        $this->assertSame('Action', Psr4Map::of($this->root)->namespaceOf('src/Action'));
    }
}
