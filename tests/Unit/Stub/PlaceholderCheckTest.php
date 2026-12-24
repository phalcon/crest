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

namespace Crest\Tests\Unit\Stub;

use Crest\Stub\Exceptions\PlaceholderMissing;
use Crest\Stub\PlaceholderCheck;
use Crest\Stub\Stub;
use Crest\Tests\Support\ScratchDirectory;
use Crest\Tests\Support\WritesStubLists;
use PHPUnit\Framework\TestCase;

use function file_put_contents;

/**
 * The check of a published stub: a copy from before a new placeholder stops
 * the command, and the error tells how to publish the stub again.
 */
final class PlaceholderCheckTest extends TestCase
{
    use ScratchDirectory;
    use WritesStubLists;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('placeholders', 'packaged/adr');
        file_put_contents($this->root . '/packaged/adr/model-base.stub', '{{ old }}');
        $this->writeStubLists($this->root . '/packaged', ['adr' => ['adr/model-base']]);
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    public function testCheckStopsWhenTheStubHasNoPlaceholder(): void
    {
        $this->expectException(PlaceholderMissing::class);
        $this->expectExceptionMessage(
            'the published stub ' . $this->root . '/packaged/adr/model-base.stub has no {{ new }}; '
            . 'publish it again with crest stub:publish model-base --force, and make your changes in it again'
        );

        (new PlaceholderCheck(new Stub($this->root . '/packaged', 'adr')))->check('model-base', 'new');
    }

    public function testCheckWithTheFlavorOptionNamesTheFlavor(): void
    {
        // `new` runs outside a project, so the stub:publish line needs the
        // flavor.
        $this->expectException(PlaceholderMissing::class);
        $this->expectExceptionMessage(
            'the published stub ' . $this->root . '/packaged/adr/model-base.stub has no {{ new }}; '
            . 'publish it again with crest stub:publish model-base --flavor=adr --force, '
            . 'and make your changes in it again'
        );

        (new PlaceholderCheck(new Stub($this->root . '/packaged', 'adr'), true))->check('model-base', 'new');
    }
}
