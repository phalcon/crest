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

use Crest\Project\ConfigFile;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function file_put_contents;

final class ConfigFileTest extends TestCase
{
    use ScratchDirectory;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('config-file');
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    public function testLoadGivesTheArrayOfTheFile(): void
    {
        file_put_contents(
            $this->root . '/crest.php',
            "<?php return ['flavor' => 'adr', 'paths' => ['views' => false]];"
        );

        $this->assertSame(
            ['flavor' => 'adr', 'paths' => ['views' => false]],
            ConfigFile::load($this->root . '/crest.php')
        );
    }
}
