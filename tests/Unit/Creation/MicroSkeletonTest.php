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

use Crest\Creation\Answers;
use Crest\Creation\DatabaseChoice;
use Crest\Creation\MicroSkeleton;
use Crest\Flavor\Flavor;
use Crest\Paths;
use Crest\Project\Runtime;
use Crest\Stub\Stub;
use PHPUnit\Framework\TestCase;

/**
 * The Micro project of `new` (#17): the front mounts the handlers, and
 * IndexHandler answers GET / with JSON. The project has no views.
 */
final class MicroSkeletonTest extends TestCase
{
    /**
     * The files of each Micro project.
     */
    private const FILES = [
        'project-htrouter'     => '.htrouter.php',
        'project-index'        => 'public/index.php',
        'project-provider-url' => 'src/Providers/UrlProvider.php',
    ];

    public function testADatabaseAddsItsProvider(): void
    {
        $this->assertSame(
            [...self::FILES, 'project-provider-db' => 'src/Providers/DbProvider.php'],
            (new MicroSkeleton())->files($this->answers(DatabaseChoice::MYSQL))
        );
        $this->assertSame(
            [...self::FILES, 'project-provider-db-sqlite' => 'src/Providers/DbProvider.php'],
            (new MicroSkeleton())->files($this->answers(DatabaseChoice::SQLITE))
        );
    }

    public function testADatabaseGivesTheFrontItsProvider(): void
    {
        $values = (new MicroSkeleton())->values($this->answers(DatabaseChoice::PGSQL));

        $this->assertSame("use Acme\\Shop\\Providers\\DbProvider;\n", $values['dbUse']);
        $this->assertSame("            new DbProvider(),\n", $values['dbProvider']);
        // The SQLite file is relative to the project root.
        $this->assertSame(
            "            new DbProvider(\$this->projectRoot),\n",
            (new MicroSkeleton())->values($this->answers(DatabaseChoice::SQLITE))['dbProvider']
        );
    }

    public function testItIsTheMicroFlavor(): void
    {
        $this->assertSame(Flavor::MICRO, (new MicroSkeleton())->flavor());
    }

    public function testItsOnlyEngineIsNone(): void
    {
        $this->assertSame(['none'], (new MicroSkeleton())->engines()->names());
    }

    public function testTheEntryIsIndexHandler(): void
    {
        $this->assertSame('src/Handlers/IndexHandler.php', (new MicroSkeleton())->entry());
    }

    public function testTheFilesAreTheWebFilesAndTheUrlProvider(): void
    {
        // project-front, project-readme and the docker files are in
        // ProjectFiles::FILES: the list of the flavor gives their files.
        $this->assertSame(self::FILES, (new MicroSkeleton())->files($this->answers()));
    }

    public function testTheSeedIsIndexHandlerFromTheHandlerStub(): void
    {
        $stub = new Stub(Paths::stubs(), 'micro');
        $seed = (new MicroSkeleton())->seed($stub, $this->answers());

        $this->assertSame(
            [
                'src/Handlers/IndexHandler.php' => $stub->render(
                    'handler',
                    ['class' => 'IndexHandler', 'namespace' => 'Acme\\Shop\\Handlers']
                ),
            ],
            $seed
        );

        $handler = $seed['src/Handlers/IndexHandler.php'];

        $this->assertStringContainsString("namespace Acme\\Shop\\Handlers;\n", $handler);
        $this->assertStringContainsString('final class IndexHandler extends Injectable', $handler);
        $this->assertStringContainsString("['status' => 'ok']", $handler);
    }

    public function testTheValuesNameTheHandlersAndTheProviders(): void
    {
        $this->assertSame(
            [
                'documentRoot'      => 'public',
                'port'              => '8080',
                'portVariable'      => 'APP_PORT',
                'router'            => '.htrouter.php',
                'dbProvider'        => '',
                'dbUse'             => '',
                'handlerNamespace'  => 'Acme\\Shop\\Handlers',
                'handlerPath'       => 'src/Handlers',
                'providerNamespace' => 'Acme\\Shop\\Providers',
                'providerPath'      => 'src/Providers',
                'seed'              => 'IndexHandler',
            ],
            (new MicroSkeleton())->values($this->answers())
        );
    }

    private function answers(DatabaseChoice $database = DatabaseChoice::NONE): Answers
    {
        return new Answers('shop', Flavor::MICRO, 'Acme\\Shop', '8.4', 'v5', Runtime::docker(), 'none', $database);
    }
}
