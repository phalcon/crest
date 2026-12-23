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

use Crest\Catalog\StubPaths;
use PHPUnit\Framework\TestCase;

/**
 * Each path is compared with a literal string. stub:publish and the lookup
 * both use StubPaths, so they agree with each other also when a path is wrong.
 */
final class StubPathsTest extends TestCase
{
    public function testADirectoryIsTheFolderInThePackage(): void
    {
        $this->assertSame(
            '/srv/crest/resources/stubs/cli',
            StubPaths::packagedDirectory('/srv/crest/resources/stubs', 'cli')
        );
    }

    public function testAnOverridePathIsInTheStubsFolderOfTheProject(): void
    {
        $this->assertSame(
            '/srv/app/resources/stubs/shared/model.stub',
            StubPaths::overridePath('/srv/app', 'shared/model')
        );
    }

    public function testAPackagedPathIsTheEntryInThePackage(): void
    {
        $this->assertSame(
            '/srv/crest/resources/stubs/mvc/controller.stub',
            StubPaths::packagedPath('/srv/crest/resources/stubs', 'mvc/controller')
        );
    }

    public function testATrailingSlashOfARootIsIgnored(): void
    {
        $this->assertSame(
            '/srv/app/resources/stubs/shared/model.stub',
            StubPaths::overridePath('/srv/app/', 'shared/model')
        );
        $this->assertSame(
            '/srv/crest/resources/stubs/mvc/controller.stub',
            StubPaths::packagedPath('/srv/crest/resources/stubs/', 'mvc/controller')
        );
        $this->assertSame(
            '/srv/crest/resources/stubs/cli',
            StubPaths::packagedDirectory('/srv/crest/resources/stubs/', 'cli')
        );
    }
}
