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

use Crest\Command\Make\ControllerCommand;
use Crest\Command\Make\HandlerCommand;
use Crest\Command\Make\MiddlewareCommand;
use Crest\Command\Make\ModuleCommand;
use Crest\Command\Make\ProviderCommand;
use Crest\Command\Make\TaskCommand;
use Crest\Console\PackageVersion;
use Crest\Paths;
use Crest\Tests\Support\GeneratesInAScratchProject;
use Phalcon\ADR\Front\AbstractHttpFront;
use Phalcon\ADR\Router\Router;
use Phalcon\Cli\Dispatcher as CliDispatcher;
use Phalcon\Container\Container;
use Phalcon\Di\Di;
use Phalcon\Di\ServiceProviderInterface;
use Phalcon\Mvc\Application;
use Phalcon\Mvc\Dispatcher;
use Phalcon\Mvc\Micro\Collection;
use Phalcon\Mvc\Router as MvcRouter;
use Phalcon\Mvc\Url;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

use function extension_loaded;
use function file_get_contents;
use function sprintf;

use const PHP_EOL;

/**
 * make:middleware, make:provider and make:controller print wiring the
 * developer copies into their project, and that wiring names framework
 * members crest holds no other reference to. Nothing otherwise links the
 * printed text to the API it describes, so a rename leaves crest confidently
 * instructing someone to write something that does not work - and the failure
 * lands on the developer, who has no reason to suspect the tool that told them
 * what to type.
 *
 * Both halves are pinned here: the command still prints the call, and the
 * framework still has the member the call names.
 */
final class GuidanceContractsTest extends TestCase
{
    use GeneratesInAScratchProject;

    protected function setUp(): void
    {
        $this->startScratchProject('make-guidance', 'src/Middleware', 'src/Provider');

        if (
            false === PackageVersion::isInstalled('phalcon/phalcon')
            && false === extension_loaded('phalcon')
        ) {
            $this->markTestSkipped('verifying the printed wiring needs Phalcon present');
        }
    }

    protected function tearDown(): void
    {
        $this->endScratchProject();
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function routes(): iterable
    {
        yield 'one word' => ['Users', 'users'];
        yield 'two words' => ['UserProfiles', 'user-profiles'];
        yield 'an acronym' => ['APIKeys', 'a-p-i-keys'];
        yield 'a name outside ASCII' => ['Ünits', 'Ünits'];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function tasks(): iterable
    {
        yield 'one word' => ['Cleanup', 'cleanup'];
        yield 'two words' => ['SendEmails', 'send-emails'];
        yield 'an acronym' => ['APIKeys', 'a-p-i-keys'];
        yield 'a name outside ASCII' => ['Ünits', 'Ünits'];
    }

    public function testControllerGuidanceNamesADispatcherMethodThatExists(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $this->runProjectCommand('make:controller', ControllerCommand::class, ['Users']);

        $this->assertStringContainsString(
            "\$dispatcher->setDefaultNamespace('App\\Controllers');",
            $this->readStdout()
        );

        $this->assertSame(['string'], $this->parameterTypes(Dispatcher::class, 'setDefaultNamespace'));
    }

    public function testHandlerGuidanceNamesCollectionMethodsThatExist(): void
    {
        $this->writeCrestPhp("['flavor' => 'micro']");

        $this->runProjectCommand('make:handler', HandlerCommand::class, ['Users']);

        $output = $this->readStdout();

        $this->assertStringContainsString('->setHandler(\\App\\Handlers\\UsersHandler::class, true)', $output);
        $this->assertStringContainsString("->setPrefix('/users')", $output);
        $this->assertStringContainsString("->get('/', 'index'),", $output);

        // The handler parameter has no type in Phalcon v5: only the lazy flag
        // is the same in v5 and v6.
        $this->assertSame('bool', $this->parameterTypes(Collection::class, 'setHandler')[1] ?? null);
        $this->assertSame(['string'], $this->parameterTypes(Collection::class, 'setPrefix'));
        $this->assertSame('string', $this->parameterTypes(Collection::class, 'get')[0] ?? null);
    }

    public function testMiddlewareGuidanceNamesARouterMethodThatExists(): void
    {
        $this->writeCrestPhp("['flavor' => 'adr']");

        $this->runProjectCommand('make:middleware', MiddlewareCommand::class, ['Auth']);

        $this->assertStringContainsString('setMiddlewareMap(', $this->readStdout());

        $this->assertSame(['array'], $this->parameterTypes(Router::class, 'setMiddlewareMap'));
    }

    public function testModuleGuidanceNamesMethodsThatExist(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $this->runProjectCommand('make:module', ModuleCommand::class, ['admin']);

        $stdout = $this->readStdout();

        $this->assertStringContainsString('$application->registerModules([', $stdout);
        $this->assertStringContainsString("\$router->add('/admin/:controller/:action/:params', [", $stdout);

        $this->assertSame(['array', 'bool'], $this->parameterTypes(Application::class, 'registerModules'));
        // Only the pattern: v5 and v6 give the other parameters other types.
        $this->assertSame('string', $this->parameterTypes(MvcRouter::class, 'add')[0]);

        // The first block of the guidance changes the run() of the front
        // controller of crest new.
        $front = (string) file_get_contents(Paths::stubs() . '/mvc/project-front.stub');

        $this->assertStringContainsString('new Application($this->boot())', $front);
        $this->assertStringContainsString('->handle($uri)', $front);
    }

    public function testMvcProviderGuidanceNamesMethodsThatExist(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $this->runProjectCommand('make:provider', ProviderCommand::class, ['Cache']);

        $stdout = $this->readStdout();

        $this->assertStringContainsString('providers()', $stdout);
        $this->assertStringContainsString('$di->register(', $stdout);

        // DiInterface has no register(). Di declares it, and FactoryDefault
        // extends Di.
        $this->assertSame([ServiceProviderInterface::class], $this->parameterTypes(Di::class, 'register'));

        // The front controller of crest new has the method that the first
        // line of the guidance names.
        $this->assertStringContainsString(
            'private function providers(): array',
            (string) file_get_contents(Paths::stubs() . '/mvc/project-front.stub')
        );
    }

    public function testProviderGuidanceNamesAFrontMethodThatExists(): void
    {
        $this->writeCrestPhp("['flavor' => 'adr']");

        $this->runProjectCommand('make:provider', ProviderCommand::class, ['Cache']);

        $stdout = $this->readStdout();

        $this->assertStringContainsString('registerProviders(', $stdout);
        $this->assertStringContainsString('parent::registerProviders(', $stdout);

        $this->assertSame(
            [Container::class],
            $this->parameterTypes(AbstractHttpFront::class, 'registerProviders')
        );
    }

    public function testScaffoldGuidanceNamesMethodsThatExist(): void
    {
        $guidance = (string) file_get_contents(Paths::stubs() . '/mvc/fragment-guidance-scaffold.stub');

        $this->assertStringContainsString('$dispatcher->setDefaultNamespace(', $guidance);
        $this->assertStringContainsString("\$url->setBaseUri('/');", $guidance);
        $this->assertStringContainsString(
            "\$url->setBaseUri('/');",
            (string) file_get_contents(Paths::stubs() . '/mvc/fragment-guidance-scaffold-module.stub')
        );
        $this->assertSame(['string'], $this->parameterTypes(Dispatcher::class, 'setDefaultNamespace'));
        $this->assertSame(['string'], $this->parameterTypes(Url::class, 'setBaseUri'));

        // The line that the guidance tells the developer to copy is the line
        // of a project from crest new.
        $this->assertStringContainsString(
            "\$url->setBaseUri('/');",
            (string) file_get_contents(Paths::stubs() . '/shared/project-provider-url.stub')
        );
    }

    public function testTaskGuidanceNamesADispatcherMethodThatExists(): void
    {
        $this->writeCrestPhp("['flavor' => 'cli']");

        $this->runProjectCommand('make:task', TaskCommand::class, ['Cleanup']);

        $this->assertStringContainsString(
            "\$dispatcher->setDefaultNamespace('App\\Tasks');",
            $this->readStdout()
        );
        $this->assertSame(['string'], $this->parameterTypes(CliDispatcher::class, 'setDefaultNamespace'));
    }

    /**
     * The entry that make:handler prints has the form of the entry of
     * IndexHandler in the front of crest new: the developer pastes it next to
     * that entry.
     */
    public function testTheHandlerGuidanceHasTheFormOfTheFront(): void
    {
        $front    = (string) file_get_contents(Paths::stubs() . '/micro/project-front.stub');
        $guidance = (string) file_get_contents(Paths::stubs() . '/micro/fragment-guidance-handler-no-views.stub');

        $this->assertStringContainsString(
            "            (new Collection())\n"
            . "                ->setHandler(\\{{ handlerNamespace }}\\{{ seed }}::class, true)\n",
            $front
        );
        $this->assertStringContainsString(
            "    (new Collection())\n"
            . "        ->setHandler(\\{{ namespace }}\\{{ class }}::class, true)\n",
            $guidance
        );
    }

    /**
     * crest makes the name of the task with its own copy of the rule of the
     * dispatcher. The real CLI dispatcher must give the class of the task
     * again from the name that the guidance prints.
     *
     * @dataProvider tasks
     */
    public function testTheNameOfTheTaskGuidanceGivesTheTaskAgain(string $name, string $task): void
    {
        $this->writeCrestPhp("['flavor' => 'cli']");

        $this->runProjectCommand('make:task', TaskCommand::class, [$name]);

        $this->assertStringContainsString('    php cli.php ' . $task . PHP_EOL, $this->readStdout());

        $dispatcher = new CliDispatcher();
        $dispatcher->setDefaultNamespace('App\\Tasks');
        $dispatcher->setTaskName($task);

        $this->assertSame('App\\Tasks\\' . $name . 'Task', $dispatcher->getHandlerClass());
    }

    public function testTheParentCallHasAnImplementationToReach(): void
    {
        // "Keep the parent call: it is what registers the ADR services" holds
        // only while the parent declares a concrete body of its own. Abstract,
        // or declared somewhere further up, and the printed advice is wrong.
        $method = new ReflectionMethod(AbstractHttpFront::class, 'registerProviders');

        $this->assertFalse($method->isAbstract());
        $this->assertSame(AbstractHttpFront::class, $method->getDeclaringClass()->getName());
    }

    /**
     * crest makes the route with its own copy of the rule of the dispatcher.
     * The real dispatcher must give the class of the controller again from
     * the route that the guidance prints.
     *
     * @dataProvider routes
     */
    public function testTheRouteOfTheGuidanceGivesTheControllerAgain(string $name, string $route): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $this->runProjectCommand('make:controller', ControllerCommand::class, [$name]);

        $this->assertStringContainsString('GET /' . $route . ' runs indexAction()', $this->readStdout());

        $dispatcher = new Dispatcher();
        $dispatcher->setDefaultNamespace('App\\Controllers');
        $dispatcher->setControllerName($route);

        $this->assertSame('App\\Controllers\\' . $name . 'Controller', $dispatcher->getHandlerClass());
    }

    /**
     * @param class-string $class
     *
     * @return list<string>
     */
    private function parameterTypes(string $class, string $method): array
    {
        $reflection = new ReflectionClass($class);

        // Checked here rather than with method_exists() at the call site: with a
        // literal class and method the analyzer folds that to a constant true,
        // so the assertion that was meant to catch a rename never ran.
        if (false === $reflection->hasMethod($method)) {
            $this->fail(
                sprintf('%s no longer declares %s(), which crest prints as guidance', $class, $method)
            );
        }

        $types = [];

        foreach ($reflection->getMethod($method)->getParameters() as $parameter) {
            $type = $parameter->getType();

            $types[] = $type instanceof ReflectionNamedType ? $type->getName() : (string) $type;
        }

        return $types;
    }
}
