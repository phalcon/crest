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

namespace Crest\Tests\Unit\Creation;

use Crest\Creation\AdrSkeleton;
use Crest\Creation\Answers;
use Crest\Creation\DatabaseChoice;
use Crest\Flavor\Flavor;
use Crest\Paths;
use Crest\Project\Runtime;
use Crest\Stub\Stub;
use PHPUnit\Framework\TestCase;

final class AdrSkeletonTest extends TestCase
{
    /**
     * The files of a web flavor: the router of PHP's built-in server and the
     * document root.
     */
    private const WEB_FILES = [
        'project-htrouter' => '.htrouter.php',
        'project-index'    => 'public/index.php',
    ];

    /**
     * The values of a web flavor.
     */
    private const WEB_VALUES = [
        'documentRoot' => 'public',
        'port'         => '8080',
        'portVariable' => 'APP_PORT',
        'router'       => '.htrouter.php',
    ];

    public function testADatabaseAddsItsProvider(): void
    {
        $this->assertSame(
            [...self::WEB_FILES, 'project-provider-db' => 'src/Provider/DbProvider.php'],
            (new AdrSkeleton())->files($this->answers(DatabaseChoice::MYSQL))
        );
        $this->assertSame(
            [...self::WEB_FILES, 'project-provider-db-sqlite' => 'src/Provider/DbProvider.php'],
            (new AdrSkeleton())->files($this->answers(DatabaseChoice::SQLITE))
        );
    }

    public function testADatabaseGivesTheFrontARegisterProvidersOverride(): void
    {
        // The form that make:provider prints, with the full class name: the
        // front needs no new use line.
        $this->assertSame(
            "\n"
            . "    protected function registerProviders(Container \$container): void\n"
            . "    {\n"
            . "        parent::registerProviders(\$container);\n"
            . "\n"
            . "        (new \\Acme\\Shop\\Provider\\DbProvider())->provide(\$container);\n"
            . "    }\n",
            (new AdrSkeleton())->values($this->answers(DatabaseChoice::MARIADB))['registerProviders']
        );
        // The SQLite file is relative to the project root.
        $this->assertStringContainsString(
            "(new \\Acme\\Shop\\Provider\\DbProvider(\$this->projectRoot))->provide(\$container);\n",
            (new AdrSkeleton())->values($this->answers(DatabaseChoice::SQLITE))['registerProviders']
        );
    }

    public function testItHasNoEngines(): void
    {
        $this->assertFalse((new AdrSkeleton())->engines()->hasEngines());
    }

    public function testItHasOnlyTheWebFiles(): void
    {
        // project-front and project-readme are in ProjectFiles::FILES: the
        // list of the flavor gives their files.
        $this->assertSame(self::WEB_FILES, (new AdrSkeleton())->files($this->answers()));
    }

    public function testItIsTheAdrFlavor(): void
    {
        $this->assertSame(Flavor::ADR, (new AdrSkeleton())->flavor());
    }

    public function testTheEntryIsTheSeedAction(): void
    {
        $this->assertSame('src/Action/Get.php', (new AdrSkeleton())->entry());
    }

    public function testTheSeedIsTheGetActionFromTheActionStub(): void
    {
        $stub = new Stub(Paths::stubs(), 'adr');

        $this->assertSame(
            [
                'src/Action/Get.php' => $stub->render(
                    'action',
                    [
                        'attributes' => '',
                        'class'      => 'Get',
                        'namespace'  => 'Acme\\Shop\\Action',
                        'params'     => '',
                    ]
                ),
            ],
            (new AdrSkeleton())->seed($stub, $this->answers())
        );
    }

    public function testTheValuesNameTheActions(): void
    {
        $this->assertSame(
            [
                ...self::WEB_VALUES,
                'actionNamespace'   => 'Acme\\Shop\\Action',
                'actionPath'        => 'src/Action',
                'providerNamespace' => 'Acme\\Shop\\Provider',
                'registerProviders' => '',
                'seed'              => 'Get',
            ],
            (new AdrSkeleton())->values($this->answers())
        );
    }

    private function answers(DatabaseChoice $database = DatabaseChoice::NONE): Answers
    {
        return new Answers('shop', Flavor::ADR, 'Acme\\Shop', '8.4', 'v5', Runtime::docker(), null, $database);
    }
}
