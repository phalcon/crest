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

use Crest\Flavor\Flavor;
use Crest\Project\Config;
use Crest\Project\ConfigReader;
use Crest\Project\Exceptions\UnknownFlavor;
use PHPUnit\Framework\TestCase;

final class ConfigReaderTest extends TestCase
{
    public function testAnUnknownFlavorStops(): void
    {
        $this->expectException(UnknownFlavor::class);
        $this->expectExceptionMessage("unknown flavor 'nope'");

        ConfigReader::flavor(['flavor' => 'nope']);
    }

    public function testTheBootstrap(): void
    {
        $this->assertNull(ConfigReader::bootstrap([]));
        $this->assertSame('App\\Front', ConfigReader::bootstrap(['bootstrap' => 'App\\Front']));
    }

    public function testTheFlavor(): void
    {
        $this->assertSame(Flavor::MVC, ConfigReader::flavor([]));
        $this->assertSame(Flavor::ADR, ConfigReader::flavor(['flavor' => 'adr']));
    }

    public function testTheNamespace(): void
    {
        $this->assertSame('App', ConfigReader::namespace([]));
        $this->assertSame('Shop', ConfigReader::namespace(['namespace' => '\\Shop\\']));
    }

    public function testTheNamespaces(): void
    {
        $this->assertSame([], ConfigReader::namespaces([]));
        $this->assertSame(
            ['action' => 'Shop\\Action', 'model' => 'Shop\\Models'],
            ConfigReader::namespaces(['namespaces' => ['action' => 'Shop\\Action', 'model' => 'Shop\\Models']])
        );
    }

    public function testThePaths(): void
    {
        $adr = ConfigReader::paths(['paths' => ['views' => 'templates']], Flavor::ADR);
        $mvc = ConfigReader::paths(['paths' => ['views' => false]], Flavor::MVC);

        $this->assertSame(Config::defaultPaths(Flavor::ADR), ConfigReader::paths([], Flavor::ADR));
        $this->assertSame('templates', $adr['views']);
        $this->assertSame(Config::defaultPaths(Flavor::ADR)['action'], $adr['action']);
        $this->assertArrayNotHasKey('views', $mvc);
        $this->assertSame(Config::defaultPaths(Flavor::MVC)['controller'], $mvc['controller']);
    }

    public function testTheStatedKeys(): void
    {
        $this->assertSame([], ConfigReader::stated([]));
        $this->assertSame(
            ['bootstrap', 'paths', 'runtime', 'runtime.service', 'paths.views'],
            ConfigReader::stated([
                'runtime'   => ['type' => 'docker', 'service' => 'web'],
                'paths'     => ['views' => false],
                'bootstrap' => 'App\\Front',
            ])
        );
    }

    public function testTheTemplateEngine(): void
    {
        $this->assertSame('phtml', ConfigReader::templateEngine([]));
        $this->assertSame('volt', ConfigReader::templateEngine(['templateEngine' => 'Volt']));
    }
}
