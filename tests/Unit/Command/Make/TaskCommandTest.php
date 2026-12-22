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

namespace Crest\Tests\Unit\Command\Make;

use Crest\Command\Make\TaskCommand;
use Crest\Tests\Support\GeneratesInAScratchProject;
use PHPUnit\Framework\TestCase;

use function file_get_contents;
use function file_put_contents;

use const PHP_EOL;

/**
 * make:task writes a task of a Phalcon CLI application (#12), and prints the
 * name that runs it. A name that the dispatcher cannot find from that name
 * stops before any write.
 */
final class TaskCommandTest extends TestCase
{
    use GeneratesInAScratchProject;

    private const CLEANUP = '/src/Tasks/CleanupTask.php';

    protected function setUp(): void
    {
        $this->startScratchProject('make-task');
        $this->writeCrestPhp("['flavor' => 'cli']");
    }

    protected function tearDown(): void
    {
        $this->endScratchProject();
    }

    /**
     * The name as typed, and the class that it gives.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function doubledSuffixes(): iterable
    {
        yield 'another case' => ['Cleanuptask', 'CleanuptaskTask'];
        yield 'all uppercase' => ['CleanupTASK', 'CleanupTASKTask'];
    }

    /**
     * The name as typed, and the name that runs the task.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function tasks(): iterable
    {
        yield 'one word' => ['Cleanup', 'cleanup'];
        yield 'two words' => ['SendEmails', 'send-emails'];
        yield 'an acronym' => ['APIKeys', 'a-p-i-keys'];
        yield 'a name outside ASCII' => ['Ünits', 'Ünits'];
    }

    /**
     * The name as typed, and the class that it gives.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function unreachableNames(): iterable
    {
        yield 'a lowercase first letter' => ['cleanup', 'cleanupTask'];
        yield 'an underscore' => ['Send_Emails', 'Send_EmailsTask'];
        yield 'only the suffix' => ['Task', 'Task'];
    }

    public function testADeclaredTaskPathIsUsed(): void
    {
        // A project that keeps its classes in app/.
        $this->writeComposerJson(['Shop\\' => 'app/']);
        $this->writeCrestPhp("['flavor' => 'cli', 'paths' => ['task' => 'app/Tasks']]");

        $status = $this->runCommand(['Cleanup']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            "namespace Shop\\Tasks;\n",
            (string) file_get_contents($this->root . '/app/Tasks/CleanupTask.php')
        );
    }

    /**
     * @dataProvider unreachableNames
     */
    public function testANameThatTheDispatcherCannotFindStopsTheCommand(string $name, string $class): void
    {
        $status = $this->runCommand([$name]);

        $this->assertSame(1, $status);
        $this->assertSame(
            "crest: '" . $name . "' gives " . $class
            . ", which the dispatcher cannot find from a task name; use a name like 'Cleanup'" . PHP_EOL,
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/src/Tasks');
    }

    public function testAnMvcProjectGetsTheFlavorError(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $status = $this->runCommand(['Cleanup']);

        $this->assertSame(1, $status);
        $this->assertSame(
            "crest: make:task does not support the 'mvc' flavor of this project; it supports: cli" . PHP_EOL,
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/src/Tasks');
    }

    public function testAnUnusableNameIsReported(): void
    {
        $status = $this->runCommand(['Admin/Sample']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("'Admin/Sample' is not a usable class name", $this->readStderr());
    }

    /**
     * @dataProvider doubledSuffixes
     */
    public function testASuffixTwiceStopsTheCommand(string $name, string $class): void
    {
        $status = $this->runCommand([$name]);

        $this->assertSame(1, $status);
        $this->assertSame(
            "crest: '" . $name . "' gives " . $class . ", with 'Task' twice; type the name without 'Task'"
            . PHP_EOL,
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/src/Tasks');
    }

    public function testDefinitionNamesItself(): void
    {
        $definition = (new TaskCommand())->define();

        $this->assertSame('make:task', $definition->getName());
        $this->assertSame('Create a task', $definition->getDescription());
    }

    public function testForceOverwritesAnExistingFile(): void
    {
        $this->runCommand(['Cleanup']);
        file_put_contents($this->root . self::CLEANUP, 'stale');

        $status = $this->runCommand(['Cleanup', '--force']);

        $this->assertSame(0, $status);
        $this->assertSame($this->wholeTask(), (string) file_get_contents($this->root . self::CLEANUP));
    }

    public function testNameArgumentIsRequired(): void
    {
        $status = $this->runCommand([]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("missing required argument 'name'", $this->readStderr());
    }

    public function testRefusesToOverwriteWithoutForce(): void
    {
        $this->runCommand(['Cleanup']);
        file_put_contents($this->root . self::CLEANUP, 'mine');

        $status = $this->runCommand(['Cleanup']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('already exists', $this->readStderr());
        $this->assertSame('mine', (string) file_get_contents($this->root . self::CLEANUP));
    }

    public function testTheFirstRunWritesTheTaskAndTheGuidance(): void
    {
        // Asserted whole: the guidance is the command that the developer
        // copies, and the blank lines around each snippet are part of it.
        $status = $this->runCommand(['Cleanup']);

        $expected = 'Created ' . $this->root . self::CLEANUP . PHP_EOL
            . 'Run it with:' . PHP_EOL
            . PHP_EOL
            . '    php cli.php cleanup' . PHP_EOL
            . PHP_EOL
            . 'The dispatcher finds it only when its default namespace is this namespace:' . PHP_EOL
            . PHP_EOL
            . "    \$dispatcher->setDefaultNamespace('App\\Tasks');" . PHP_EOL;

        $this->assertSame(0, $status);
        $this->assertSame($expected, $this->readStdout());
    }

    /**
     * @dataProvider tasks
     */
    public function testTheGuidanceNamesTheTask(string $name, string $task): void
    {
        $status = $this->runCommand([$name]);

        $this->assertSame(0, $status);
        $this->assertStringContainsString('    php cli.php ' . $task . PHP_EOL, $this->readStdout());
    }

    public function testTheSuffixIsNotDoubledWhenTheUserSuppliesIt(): void
    {
        $status = $this->runCommand(['CleanupTask']);

        $this->assertSame(0, $status);
        $this->assertFileExists($this->root . self::CLEANUP);
        $this->assertFileDoesNotExist($this->root . '/src/Tasks/CleanupTaskTask.php');
    }

    public function testTheWholeTaskIsRendered(): void
    {
        // Asserted whole: this is generated code that nobody reviews.
        $this->runCommand(['Cleanup']);

        $this->assertSame($this->wholeTask(), (string) file_get_contents($this->root . self::CLEANUP));
    }

    /**
     * @param list<string> $arguments
     */
    private function runCommand(array $arguments): int
    {
        return $this->runProjectCommand('make:task', TaskCommand::class, $arguments);
    }

    private function wholeTask(): string
    {
        return "<?php\n"
            . "\n"
            . "declare(strict_types=1);\n"
            . "\n"
            . "namespace App\\Tasks;\n"
            . "\n"
            . "use Phalcon\\Cli\\Task;\n"
            . "\n"
            . "final class CleanupTask extends Task\n"
            . "{\n"
            . "    public function mainAction(): void\n"
            . "    {\n"
            . "        echo 'The task cleanup ran.' . PHP_EOL;\n"
            . "    }\n"
            . "}\n";
    }
}
