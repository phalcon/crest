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

namespace Crest\Tests\Unit\Command;

use Closure;
use Crest\Command\Make\TaskCommand;
use Crest\Command\NewCommand;
use Crest\Console\GlobalOptions;
use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Console\PackageVersion;
use Crest\Console\Parsing\Binder;
use Crest\Flavor\Flavor;
use Crest\Project\Bootstrap;
use Crest\Project\Config;
use Crest\Project\ProjectSelector;
use Crest\Tests\Support\GeneratesInAScratchProject;
use ParseError;
use Phalcon\Cli\Dispatcher\Exception as DispatcherException;
use Phalcon\Di\Di;
use Phalcon\Di\DiInterface;
use PHPUnit\Framework\TestCase;

use function class_exists;
use function extension_loaded;
use function file_get_contents;
use function file_put_contents;
use function interface_exists;
use function is_file;
use function is_int;
use function method_exists;
use function ob_get_clean;
use function ob_start;
use function preg_match_all;
use function realpath;
use function spl_autoload_register;
use function spl_autoload_unregister;
use function sprintf;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;
use function token_get_all;

use const PHP_EOL;
use const TOKEN_PARSE;

/**
 * The generated CLI project must run, not only exist (#12).
 *
 * By default, `new` runs nothing, so no other test proves the wiring:
 * crest.php names a front that crest can boot, the dispatcher finds the tasks,
 * and the front gives the exit status. This test runs the commands through
 * the generated front in this process, as cli.php does. There is no docker.
 *
 * The generated classes are declared in this process. Thus they use a
 * namespace that no other test uses. The projects with a database have
 * namespaces of their own, because their front is another class.
 */
final class GeneratedCliProjectTest extends TestCase
{
    use GeneratesInAScratchProject;

    private const ROOT_NAMESPACE = 'Scaffolded\\Cli';

    /** @var list<Closure> */
    private array $autoloaders = [];

    private string $project = '';

    protected function setUp(): void
    {
        $this->startScratchProject('generated-cli-project');

        if (
            false === PackageVersion::isInstalled('phalcon/phalcon')
            && false === extension_loaded('phalcon')
        ) {
            $this->markTestSkipped('running the generated project needs Phalcon present');
        }

        $this->project = $this->generate('tool', self::ROOT_NAMESPACE, []);
    }

    protected function tearDown(): void
    {
        foreach ($this->autoloaders as $autoloader) {
            spl_autoload_unregister($autoloader);
        }

        // FactoryDefault\Cli makes itself the default container. The next
        // test must not get the container of this one. A skipped test has no
        // Phalcon, and no project.
        if ('' !== $this->project) {
            Di::reset();
        }

        $this->endScratchProject();
    }

    /**
     * The name of the project, its namespace and its database option.
     *
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function databases(): iterable
    {
        yield 'mysql' => ['tool-db', 'Scaffolded\\CliWithDatabase', ['--database', 'mysql']];
        yield 'sqlite' => ['tool-sqlite', 'Scaffolded\\CliWithSqlite', ['--database', 'sqlite']];
    }

    public function testAnUnknownTaskStops(): void
    {
        $this->expectException(DispatcherException::class);

        $this->runCli(['cli.php', 'nothing']);
    }

    /**
     * The db service connects at the first use, so the main task runs with
     * no database server.
     *
     * @param list<string> $options
     *
     * @dataProvider databases
     */
    public function testAProjectWithADatabaseRunsTheMainTask(string $name, string $namespace, array $options): void
    {
        $this->project = $this->generate($name, $namespace, $options);

        $this->assertSame([0, 'The task main ran.' . PHP_EOL], $this->runCli(['cli.php']));
        $this->assertInstanceOf(DiInterface::class, $this->container());
        $this->assertTrue($this->container()->has('db'));
    }

    public function testATaskFromMakeTaskRunsByThePrintedName(): void
    {
        // new and make:task work together: the task goes where the
        // dispatcher of the generated project looks for it, and the printed
        // name runs it.
        $command = new TaskCommand();

        $status = $command->handle(
            new Input(
                'make:task',
                (new Binder($command->define()->merge(GlobalOptions::globals())))
                    ->bind(['SendEmails', '--directory', $this->project])
            ),
            new Output($this->stdout, $this->stderr, false)
        );

        $this->assertSame(0, $status);
        $this->assertStringContainsString('    php cli.php send-emails' . PHP_EOL, $this->readStdout());
        $this->assertSame([0, 'The task send-emails ran.' . PHP_EOL], $this->runCli(['cli.php', 'send-emails']));
    }

    public function testCrestBootsTheGeneratedFrontController(): void
    {
        $this->assertInstanceOf(DiInterface::class, $this->container());
    }

    /**
     * @param list<string> $options
     *
     * @dataProvider databases
     */
    public function testEveryFileOfAProjectWithADatabaseParsesAndItsImportsResolve(
        string $name,
        string $namespace,
        array $options
    ): void {
        $this->project = $this->generate($name, $namespace, $options);

        $this->assertParsesAndImportsResolve(
            ['cli.php', 'crest.php', 'src/AppFront.php', 'src/Providers/DbProvider.php']
        );
    }

    public function testEveryGeneratedFileParsesAndItsImportsResolve(): void
    {
        $this->assertParsesAndImportsResolve(
            [
                'cli.php',
                'crest.php',
                'src/AppFront.php',
                'src/Providers/DispatcherProvider.php',
                'src/Tasks/MainTask.php',
            ]
        );
    }

    public function testTheExitStatusIsTheIntThatAnActionReturns(): void
    {
        $this->writeTask(
            'ExitTask',
            "    public function mainAction(): int\n    {\n        return 3;\n    }\n"
        );

        $this->assertSame([3, ''], $this->runCli(['cli.php', 'exit']));
    }

    public function testTheGeneratedConfigurationIsReadByCrest(): void
    {
        $config = Config::discover(new ProjectSelector($this->project));

        $this->assertSame(Flavor::CLI, $config->flavor());
        $this->assertSame(self::ROOT_NAMESPACE, $config->namespace());
        $this->assertSame(self::ROOT_NAMESPACE . '\\AppFront', $config->bootstrap());
        $this->assertSame($this->project . '/src/Tasks', $config->path('task'));
        $this->assertSame(self::ROOT_NAMESPACE . '\\Tasks', $config->namespaceFor('task'));
        $this->assertSame($this->project . '/src/Models', $config->path('model'));
        $this->assertSame(self::ROOT_NAMESPACE . '\\Models', $config->namespaceFor('model'));
        $this->assertSame($this->project . '/src/Providers', $config->path('provider'));
    }

    public function testTheMainTaskRuns(): void
    {
        $this->assertSame([0, 'The task main ran.' . PHP_EOL], $this->runCli(['cli.php']));
    }

    public function testTheParamsReachTheAction(): void
    {
        $this->writeTask(
            'ShowTask',
            "    public function showAction(string \$first, string \$second): void\n"
            . "    {\n"
            . "        echo \$first . ',' . \$second . PHP_EOL;\n"
            . "    }\n"
        );

        $this->assertSame([0, 'a,b' . PHP_EOL], $this->runCli(['cli.php', 'show', 'show', 'a', 'b']));
    }

    /**
     * Each file parses, and each class that it imports exists.
     *
     * @param list<string> $files
     */
    private function assertParsesAndImportsResolve(array $files): void
    {
        foreach ($files as $path) {
            $code = (string) file_get_contents($this->project . '/' . $path);

            try {
                $this->assertNotEmpty(token_get_all($code, TOKEN_PARSE));
            } catch (ParseError $error) {
                $this->fail(sprintf('%s does not parse: %s', $path, $error->getMessage()));
            }

            preg_match_all('/^use\s+(?!function\s|const\s)([\w\\\\]+)/m', $code, $matches);

            foreach ($matches[1] as $import) {
                $this->assertTrue(
                    class_exists($import) || interface_exists($import),
                    sprintf('%s imports %s, which does not exist', $path, $import)
                );
            }
        }
    }

    /**
     * The container of the front that crest.php names, as crest boots it.
     */
    private function container(): DiInterface
    {
        $container = Bootstrap::container(Config::discover(new ProjectSelector($this->project)));

        if (false === $container instanceof DiInterface) {
            $this->fail('boot() did not return a DI container');
        }

        return $container;
    }

    /**
     * Runs `new` for a CLI project in the scratch folder, and loads its
     * classes as its own composer.json does: the root namespace maps to
     * src/. The project has no vendor/ yet.
     *
     * @param list<string> $options
     */
    private function generate(string $name, string $namespace, array $options): string
    {
        $this->runProjectCommand(
            'new',
            NewCommand::class,
            [$name, '--flavor', 'cli', '--namespace', $namespace, ...$options]
        );

        $source     = $this->root . '/' . $name . '/src/';
        $autoloader = static function (string $class) use ($namespace, $source): void {
            $prefix = $namespace . '\\';

            if (false === str_starts_with($class, $prefix)) {
                return;
            }

            $file = $source . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

            if (true === is_file($file)) {
                require $file;
            }
        };

        spl_autoload_register($autoloader);

        $this->autoloaders[] = $autoloader;

        // The form that crest gets from realpath().
        return (string) realpath($this->root . '/' . $name);
    }

    /**
     * Runs the command line through the generated front, as cli.php does, but
     * in this process. Gives the exit status and the output.
     *
     * @param list<string> $argv
     *
     * @return array{int, string}
     */
    private function runCli(array $argv): array
    {
        // The class that crest.php names, as Bootstrap reads it. A literal
        // class name here would make PHPStan look for a class that exists only
        // at run time.
        $class = Config::discover(new ProjectSelector($this->project))->bootstrap();

        if (null === $class) {
            $this->fail('crest.php names no front');
        }

        $front = new $class($this->project);

        if (false === method_exists($front, 'run')) {
            $this->fail(sprintf('%s has no run()', $class));
        }

        ob_start();

        try {
            $status = $front->run($argv);
        } finally {
            $output = (string) ob_get_clean();
        }

        if (false === is_int($status)) {
            $this->fail(sprintf('%s::run() did not return an int', $class));
        }

        return [$status, $output];
    }

    /**
     * A task of the developer, in the namespace of the tasks.
     */
    private function writeTask(string $class, string $body): void
    {
        file_put_contents(
            $this->project . '/src/Tasks/' . $class . '.php',
            "<?php\n\ndeclare(strict_types=1);\n\nnamespace " . self::ROOT_NAMESPACE . "\\Tasks;\n\n"
            . "use Phalcon\\Cli\\Task;\n\nfinal class " . $class . " extends Task\n{\n" . $body . "}\n"
        );
    }
}
