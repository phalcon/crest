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

use Crest\Catalog\Catalog;
use Crest\Catalog\Exceptions\FlavorNotListed;
use Crest\Catalog\Exceptions\ListNotFound;
use Crest\Catalog\Exceptions\ListNotValid;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function file_put_contents;
use function unlink;

/**
 * The catalog reads the flavors.php of a stubs folder that the test makes.
 */
final class CatalogTest extends TestCase
{
    use ScratchDirectory;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('catalog');
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    /**
     * The body of a flavors.php that is not valid, and the reason that the
     * error gives.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function notValid(): iterable
    {
        yield 'no array' => ["return 'mvc';", 'the file must return an array'];
        yield 'no return' => ['', 'the file must return an array'];
        yield 'a key that is a number' => [
            "return [['mvc/model']];",
            'the key of a list must be a flavor name',
        ];
        yield 'an empty key' => [
            "return ['' => []];",
            'the key of a list must be a flavor name',
        ];
        yield 'a key with a slash' => [
            "return ['m/v' => []];",
            'the key of a list must be a flavor name',
        ];
        yield 'a list that is a string' => [
            "return ['mvc' => 'shared/model'];",
            "the list of 'mvc' must be a list of entries",
        ];
        yield 'a list with a string key' => [
            "return ['mvc' => ['model' => 'shared/model']];",
            "the list of 'mvc' must be a list of entries",
        ];
        yield 'an entry that is a number' => [
            "return ['mvc' => [1]];",
            "the list of 'mvc' has an entry that is not a string",
        ];
        yield 'an entry with the extension' => [
            "return ['mvc' => ['shared/model.stub']];",
            "the list of 'mvc' has an entry that is not folder/file: 'shared/model.stub'",
        ];
        yield 'an entry out of the folder' => [
            "return ['mvc' => ['../model']];",
            "the list of 'mvc' has an entry that is not folder/file: '../model'",
        ];
        yield 'an entry with no folder' => [
            "return ['mvc' => ['model']];",
            "the list of 'mvc' has an entry that is not folder/file: 'model'",
        ];
        yield 'an entry with two folders' => [
            "return ['mvc' => ['shared/mvc/model']];",
            "the list of 'mvc' has an entry that is not folder/file: 'shared/mvc/model'",
        ];
        yield 'an entry with a line break at the end' => [
            "return ['mvc' => [\"shared/model\\n\"]];",
            "the list of 'mvc' has an entry that is not folder/file: 'shared/model\n'",
        ];
        yield 'a name two times' => [
            "return ['mvc' => ['mvc/model', 'shared/model']];",
            "the list of 'mvc' names 'model' two times",
        ];
        yield 'a name two times in the second list' => [
            "return ['adr' => ['adr/action'], 'mvc' => ['shared/model', 'shared/model']];",
            "the list of 'mvc' names 'model' two times",
        ];
    }

    /**
     * @dataProvider notValid
     */
    public function testAFileThatIsNotValidStops(string $php, string $reason): void
    {
        $this->writeFlavors($php);

        $this->expectException(ListNotValid::class);
        $this->expectExceptionMessage(
            'stub lists in ' . $this->root . '/flavors.php are not valid: ' . $reason
        );

        (new Catalog($this->root))->list('mvc');
    }

    public function testAFlavorWithNoListStops(): void
    {
        $this->writeFlavors("return ['mvc' => ['mvc/controller']];");

        $this->expectException(FlavorNotListed::class);
        $this->expectExceptionMessage("no stub list for the flavor 'cli'");

        (new Catalog($this->root))->list('cli');
    }

    public function testAListGivesTheEntryOfEachName(): void
    {
        $this->writeFlavors("return ['mvc' => ['mvc/controller', 'shared/model']];");

        $list = (new Catalog($this->root))->list('mvc');

        $this->assertSame('shared/model', $list->entry('model'));
        $this->assertSame('mvc/controller', $list->entry('controller'));
        $this->assertSame('mvc', $list->flavor());
    }

    public function testAMissingFileStops(): void
    {
        $this->expectException(ListNotFound::class);
        $this->expectExceptionMessage('stub lists not found: ' . $this->root . '/flavors.php');

        (new Catalog($this->root))->list('mvc');
    }

    /**
     * PHP makes a key of digits an int. The name must stay a string.
     */
    public function testANameOfDigitsIsAString(): void
    {
        $this->writeFlavors("return ['mvc' => ['shared/404']];");

        $list = (new Catalog($this->root))->list('mvc');

        $this->assertSame(['404'], $list->names());
        $this->assertSame('shared/404', $list->entry('404'));
    }

    public function testTheFileIsReadOneTime(): void
    {
        $this->writeFlavors("return ['mvc' => ['mvc/controller']];");

        $catalog = new Catalog($this->root);
        $catalog->list('mvc');

        unlink($this->root . '/flavors.php');

        $this->assertSame(['mvc'], $catalog->flavors());
    }

    public function testTheFlavorsAreTheKeysInByteOrder(): void
    {
        $this->writeFlavors("return ['mvc' => [], 'adr' => []];");

        $this->assertSame(['adr', 'mvc'], (new Catalog($this->root))->flavors());
    }

    private function writeFlavors(string $php): void
    {
        file_put_contents($this->root . '/flavors.php', "<?php\n\n" . $php . "\n");
    }
}
