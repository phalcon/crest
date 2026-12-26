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
use Crest\Command\Make\HandlerCommand;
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
use Phalcon\Di\Di;
use Phalcon\Di\DiInterface;
use Phalcon\Di\FactoryDefault;
use Phalcon\Http\ResponseInterface;
use Phalcon\Mvc\Url;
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
use function preg_match;
use function preg_match_all;
use function preg_replace;
use function realpath;
use function spl_autoload_register;
use function spl_autoload_unregister;
use function sprintf;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;
use function token_get_all;

use const TOKEN_PARSE;

/**
 * The generated Micro project must run, not only exist (#17).
 *
 * By default, `new` runs nothing, so no other test proves the wiring:
 * crest.php names a front that crest can boot, routes() mounts the handler,
 * and Micro sends the response that the handler returns. This test sends the
 * requests through the generated front in this process, as public/index.php
 * does. There is no docker and no HTTP.
 *
 * The generated classes are declared in this process. Thus they use a
 * namespace that no other test uses. The projects with a database have
 * namespaces of their own, because their front is another class.
 */
final class GeneratedMicroProjectTest extends TestCase
{
    use GeneratesInAScratchProject;

    private const DATABASE_NAMESPACE = 'Scaffolded\\MicroWithDatabase';

    /**
     * The front of the make:handler test gets a new entry, so it is a class
     * of its own.
     */
    private const HANDLER_NAMESPACE = 'Scaffolded\\MicroWithHandler';

    private const ROOT_NAMESPACE = 'Scaffolded\\Micro';

    /** @var list<Closure> */
    private array $autoloaders = [];

    private string $project = '';

    /** @var array<mixed> */
    private array $server = [];

    protected function setUp(): void
    {
        $this->startScratchProject('generated-micro-project');
        $this->server = $_SERVER;

        if (
            false === PackageVersion::isInstalled('phalcon/phalcon')
            && false === extension_loaded('phalcon')
        ) {
            $this->markTestSkipped('running the generated project needs Phalcon present');
        }

        $this->project = $this->generate('shop', self::ROOT_NAMESPACE, []);
    }

    protected function tearDown(): void
    {
        foreach ($this->autoloaders as $autoloader) {
            spl_autoload_unregister($autoloader);
        }

        // The front makes its container the default container. The next test
        // must not get the container of this one. A skipped test has no
        // Phalcon, and no project.
        if ('' !== $this->project) {
            Di::reset();
        }

        $_SERVER = $this->server;

        $this->endScratchProject();
    }

    /**
     * The name of the project, its namespace and its database option.
     *
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function databases(): iterable
    {
        yield 'mariadb' => ['shop-mariadb', 'Scaffolded\\MicroWithMariadb', ['--database', 'mariadb']];
        yield 'mysql' => ['shop-mysql', 'Scaffolded\\MicroWithMysql', ['--database', 'mysql']];
        yield 'pgsql' => ['shop-pgsql', 'Scaffolded\\MicroWithPgsql', ['--database', 'pgsql']];
        yield 'sqlite' => ['shop-sqlite', 'Scaffolded\\MicroWithSqlite', ['--database', 'sqlite']];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function phpSelfValues(): iterable
    {
        yield 'the front file' => ['/index.php'];
        yield 'a page' => ['/users/create'];
        yield 'the front file and a page' => ['/index.php/users/create'];
        yield 'the front file and a page with an id' => ['/index.php/users/edit/5'];
    }

    public function testAHandlerFromMakeHandlerAnswersOnThePrintedPrefix(): void
    {
        // new, make:handler and the printed entry work together: the entry,
        // pasted into routes() as it is, mounts the handler on its prefix.
        $this->project = $this->generate('shop-handler', self::HANDLER_NAMESPACE, []);

        $command = new HandlerCommand();

        $status = $command->handle(
            new Input(
                'make:handler',
                (new Binder($command->define()->merge(GlobalOptions::globals())))
                    ->bind(['UserProfiles', '--directory', $this->project])
            ),
            new Output($this->stdout, $this->stderr, false)
        );

        $this->assertSame(0, $status);

        $output = str_replace("\r\n", "\n", $this->readStdout());

        if (1 !== preg_match("/routes\\(\\) in your front controller:\n\n((?: {4}.+\n)+)\n/", $output, $matches)) {
            $this->fail('make:handler printed no entry for routes()');
        }

        // The entries of routes() have eight more spaces than the printed
        // entry.
        $front = $this->project . '/src/AppFront.php';
        $first = "            (new Collection())\n                ->setHandler(";
        $entry = (string) preg_replace('/^/m', '        ', $matches[1]);

        file_put_contents($front, str_replace($first, $entry . $first, (string) file_get_contents($front)));

        $this->assertSame('{"status":"ok"}', $this->get('/user-profiles'));
        $this->assertContains($this->statusCode(), [null, 200]);
        $this->assertSame('{"status":"ok"}', $this->get('/'));
    }

    public function testAHandlerGetsTheContainerOfItsFront(): void
    {
        // A handler gets its services from the default container. Another
        // container is the default before the request: the front must make
        // its own container the default.
        $other = new FactoryDefault();

        Di::setDefault($other);

        $this->assertSame('{"status":"ok"}', $this->get('/'));

        $response = $other->getShared('response');

        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertSame('', (string) $response->getContent());
    }

    public function testAProjectWithADatabaseAnswersGetSlashWithNoDatabase(): void
    {
        // The db service connects at the first use, and GET / does not use
        // it. There is no MySQL server here.
        $this->project = $this->generate('shop-db', self::DATABASE_NAMESPACE, ['--database', 'mysql']);

        $this->assertSame('{"status":"ok"}', $this->get('/'));
    }

    public function testAUriWithNoRouteGivesTheStatus404(): void
    {
        $this->assertSame('{"status":"not found"}', $this->get('/nothing'));
        $this->assertSame(404, $this->statusCode());
    }

    public function testCrestBootsTheGeneratedFront(): void
    {
        $this->assertInstanceOf(
            DiInterface::class,
            Bootstrap::container(Config::discover(new ProjectSelector($this->project)))
        );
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

        $this->assertParsesAndImportsResolve(['crest.php', 'src/AppFront.php', 'src/Providers/DbProvider.php']);
    }

    public function testEveryGeneratedFileParsesAndItsImportsResolve(): void
    {
        $this->assertParsesAndImportsResolve(
            [
                'crest.php',
                '.htrouter.php',
                'public/index.php',
                'src/AppFront.php',
                'src/Handlers/IndexHandler.php',
                'src/Providers/UrlProvider.php',
            ]
        );
    }

    public function testGetSlashAnswersWithTheJsonOfIndexHandler(): void
    {
        $this->assertSame('{"status":"ok"}', $this->get('/'));
        // No status is 200: the handler sets none when it succeeds.
        $this->assertContains($this->statusCode(), [null, 200]);
    }

    public function testGetSlashWithAQueryStringReachesIndexHandler(): void
    {
        $this->assertSame('{"status":"ok"}', $this->get('/?page=2'));
    }

    public function testTheGeneratedConfigurationIsReadByCrest(): void
    {
        $config = Config::discover(new ProjectSelector($this->project));

        $this->assertSame(Flavor::MICRO, $config->flavor());
        $this->assertSame(self::ROOT_NAMESPACE, $config->namespace());
        $this->assertSame(self::ROOT_NAMESPACE . '\\AppFront', $config->bootstrap());
        $this->assertSame(self::ROOT_NAMESPACE . '\\Handlers', $config->namespaceFor('handler'));
        $this->assertSame($this->project . '/src/Handlers', $config->path('handler'));
        $this->assertSame($this->project . '/src/Providers', $config->path('provider'));
        $this->assertFalse($config->hasViews());
    }

    /**
     * @dataProvider phpSelfValues
     */
    public function testTheUrlServiceDoesNotReadPhpSelf(string $phpSelf): void
    {
        // With no provider, /users/create gives /users/users.
        $_SERVER['PHP_SELF'] = $phpSelf;

        $container = Bootstrap::container(Config::discover(new ProjectSelector($this->project)));

        if (false === $container instanceof DiInterface) {
            $this->fail('boot() did not return a DI container');
        }

        $url = $container->getShared('url');

        $this->assertInstanceOf(Url::class, $url);
        $this->assertSame('/users', $url->get('users'));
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
     * Runs `new` for a Micro project in the scratch folder, and loads its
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
            [$name, '--flavor', 'micro', '--namespace', $namespace, ...$options]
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
     * Sends a GET request through the generated front, as public/index.php
     * does, but in this process. Micro sends the response, so the content is
     * the output of run().
     */
    private function get(string $uri): string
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

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI']    = $uri;

        ob_start();

        try {
            $status = $front->run();
        } finally {
            $output = (string) ob_get_clean();
        }

        $this->assertTrue(is_int($status), sprintf('%s::run() did not return an int', $class));
        $this->assertSame(0, $status);

        return $output;
    }

    /**
     * The status of the response that the last request sent. The front made
     * its container the default container.
     */
    private function statusCode(): ?int
    {
        $response = Di::getDefault()?->getShared('response');

        if (false === $response instanceof ResponseInterface) {
            $this->fail('the default container has no response');
        }

        return $response->getStatusCode();
    }
}
