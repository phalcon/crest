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
use Crest\Creation\CliSkeleton;
use Crest\Creation\DatabaseChoice;
use Crest\Flavor\Flavor;
use Crest\Paths;
use Crest\Project\Runtime;
use Crest\Stub\Stub;
use PHPUnit\Framework\TestCase;

/**
 * The CLI project of `new` (#12): cli.php runs the tasks, and the project has
 * no web file and no web value.
 */
final class CliSkeletonTest extends TestCase
{
    /**
     * The files of each CLI project.
     */
    private const FILES = [
        'project-cli'                 => 'cli.php',
        'project-provider-dispatcher' => 'src/Providers/DispatcherProvider.php',
    ];

    public function testADatabaseAddsItsProvider(): void
    {
        $this->assertSame(
            [...self::FILES, 'project-provider-db' => 'src/Providers/DbProvider.php'],
            (new CliSkeleton())->files($this->answers(DatabaseChoice::MYSQL))
        );
        $this->assertSame(
            [...self::FILES, 'project-provider-db-sqlite' => 'src/Providers/DbProvider.php'],
            (new CliSkeleton())->files($this->answers(DatabaseChoice::SQLITE))
        );
    }

    public function testADatabaseGivesTheFrontItsProvider(): void
    {
        $values = (new CliSkeleton())->values($this->answers(DatabaseChoice::MYSQL));

        $this->assertSame("use Acme\\Shop\\Providers\\DbProvider;\n", $values['dbUse']);
        $this->assertSame("            new DbProvider(),\n", $values['dbProvider']);
        // The SQLite file is relative to the project root.
        $this->assertSame(
            "            new DbProvider(\$this->projectRoot),\n",
            (new CliSkeleton())->values($this->answers(DatabaseChoice::SQLITE))['dbProvider']
        );
    }

    public function testItHasNoEngines(): void
    {
        $this->assertFalse((new CliSkeleton())->engines()->hasEngines());
    }

    public function testItHasNoWebFiles(): void
    {
        // project-front, project-readme and the docker files are in
        // ProjectFiles::FILES: the list of the flavor gives their files.
        $this->assertSame(self::FILES, (new CliSkeleton())->files($this->answers()));
    }

    public function testItIsTheCliFlavor(): void
    {
        $this->assertSame(Flavor::CLI, (new CliSkeleton())->flavor());
    }

    public function testTheEntryIsTheMainTask(): void
    {
        $this->assertSame('src/Tasks/MainTask.php', (new CliSkeleton())->entry());
    }

    public function testTheSeedIsTheMainTaskFromTheTaskStub(): void
    {
        $stub = new Stub(Paths::stubs(), 'cli');

        $this->assertSame(
            [
                'src/Tasks/MainTask.php' => $stub->render(
                    'task',
                    ['class' => 'MainTask', 'namespace' => 'Acme\\Shop\\Tasks', 'task' => 'main']
                ),
            ],
            (new CliSkeleton())->seed($stub, $this->answers())
        );
    }

    public function testTheValuesNameTheTasksAndTheProviders(): void
    {
        $this->assertSame(
            [
                'cliScript'          => 'cli.php',
                'dbProvider'         => '',
                'dbUse'              => '',
                'dispatcherUseFirst' => "use Phalcon\\Cli\\Dispatcher;\n",
                'dispatcherUseLast'  => '',
                'handlerNamespace'   => 'Acme\\Shop\\Tasks',
                'handlers'           => 'tasks',
                'providerNamespace'  => 'Acme\\Shop\\Providers',
                'providerPath'       => 'src/Providers',
                'seed'               => 'MainTask',
                'taskPath'           => 'src/Tasks',
            ],
            (new CliSkeleton())->values($this->answers())
        );
    }

    private function answers(DatabaseChoice $database = DatabaseChoice::NONE): Answers
    {
        return new Answers('shop', Flavor::CLI, 'Acme\\Shop', '8.4', 'v5', Runtime::docker(), null, $database);
    }
}
