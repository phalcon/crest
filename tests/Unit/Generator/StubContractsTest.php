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

namespace Crest\Tests\Unit\Generator;

use Crest\Attribute\PropertyName;
use Crest\Attribute\RelationAlias;
use Crest\Catalog\Catalog;
use Crest\Console\PackageVersion;
use Crest\Generator\Model\PropertyNames;
use Crest\Generator\Model\RelationAliases;
use Crest\Paths;
use Crest\Stub\Stub;
use Crest\Tests\Support\ScratchDirectory;
use ParseError;
use Phalcon\Cli\Task;
use Phalcon\Contracts\ADR\Action;
use Phalcon\Contracts\ADR\Handler;
use Phalcon\Contracts\ADR\Middleware;
use Phalcon\Contracts\ADR\Payload\Payload;
use Phalcon\Contracts\ADR\Responder\Responder;
use Phalcon\Contracts\Container\Service\Collection;
use Phalcon\Contracts\Container\Service\Provider;
use Phalcon\Contracts\Http\AttributeRequest;
use Phalcon\Di\Di;
use Phalcon\Di\DiInterface;
use Phalcon\Di\Injectable;
use Phalcon\Di\ServiceProviderInterface;
use Phalcon\Forms\Form;
use Phalcon\Http\RequestInterface;
use Phalcon\Http\ResponseInterface;
use Phalcon\Mvc\Controller;
use Phalcon\Mvc\Dispatcher;
use Phalcon\Mvc\Model;
use Phalcon\Mvc\ModuleDefinitionInterface;
use Phalcon\Mvc\View;
use Phalcon\Mvc\View\Engine\Volt\Compiler;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionNamedType;

use function class_exists;
use function enum_exists;
use function extension_loaded;
use function file_put_contents;
use function get_parent_class;
use function interface_exists;
use function method_exists;
use function preg_match_all;
use function rtrim;
use function sprintf;
use function str_contains;
use function str_starts_with;
use function token_get_all;
use function trait_exists;

use const DIRECTORY_SEPARATOR;
use const TOKEN_PARSE;

/**
 * The packaged stubs name framework classes as text, and nothing else in the
 * suite reads a stub as code. Without these tests a rename on the framework side
 * ships a generator that writes a file the project cannot autoload, while every
 * other assertion still passes.
 */
final class StubContractsTest extends TestCase
{
    use ScratchDirectory;

    /**
     * The flavors that have packaged stubs of their own. The list of each
     * flavor also has the shared stubs.
     */
    private const FLAVORS = ['adr', 'cli', 'micro', 'mvc'];

    /**
     * Every placeholder the packaged stubs declare, as one superset. A stub that
     * gains a placeholder missing from this map fails the
     * no-placeholder-left assertion rather than quietly emitting `{{ name }}`.
     */
    private const REPLACEMENTS = [
        'alias'          => 'Generated',
        'aliases'        => '',
        'aliasNote'      => '',
        'arguments'      => '$this->projectRoot',
        'attributes'     => '',
        'base'           => 'GeneratedBase',
        'baseNamespace'  => 'App\\Generated\\Base',
        'class'          => 'GeneratedArtifact',
        'classJson'      => 'App\\\\Generated\\\\GeneratedArtifact',
        'cliScript'      => 'cli.php',
        'column'         => 'id',
        'columnMap'      => '',
        'columns'        => "        'id',\n",
        'command'        => 'generated',
        'elements'       => '',
        'entries'        => '',
        'extraKey'       => 'crest',
        'fields'         => "'id'",
        'form'           => 'GeneratedForm',
        'formNamespace'  => 'App\\Generated\\Forms',
        'front'          => 'App\\Generated\\GeneratedFront',
        'imports'        => '',
        'key'            => 'id',
        'keyLabel'       => 'Id',
        'keyValue'       => '(int) $id',
        'method'         => 'Id',
        'methods'        => '',
        'model'          => 'GeneratedModel',
        'modelNamespace' => 'App\\Generated\\Models',
        'module'         => 'generated',
        'name'           => 'id',
        'namespace'      => 'App\\Generated',
        'pairs'          => '',
        'params'         => '',
        'prefix'         => '/generated',
        'properties'     => '',
        'property'       => 'id',
        'quotedKey'      => "'id'",
        'quotedTable'    => "'generated'",
        'referenced'     => "'id'",
        'relations'      => '',
        'route'          => 'generated',
        // The schema fragment in model-base, as columnMap and relations.
        // testTheMvcModelExtendsTheFrameworkModel() renders the fragment.
        'schema'         => '',
        'table'          => 'generated',
        'task'           => 'generated',
        'template'       => 'generated/index',
        'type'           => 'int',
        'url'            => 'generated',
        'visibility'     => 'public',
    ];

    protected function setUp(): void
    {
        if (
            false === PackageVersion::isInstalled('phalcon/phalcon')
            && false === extension_loaded('phalcon')
        ) {
            $this->markTestSkipped('resolving the stub imports needs Phalcon present');
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function fragmentStubs(): iterable
    {
        foreach (self::packagedNames() as $key => [$flavor, $name]) {
            if (true === str_starts_with($name, Stub::FRAGMENT_PREFIX)) {
                yield $key => [$flavor, $name];
            }
        }
    }

    /**
     * The contract each stub declares it implements, and the parameter types the
     * generated method signature commits to.
     *
     * Resolving the import is not enough: a contract can keep its name and
     * change its shape, and a generated class whose signature no longer matches
     * the interface it declares is a fatal at declaration time - in the user's
     * project, not here.
     *
     * @return iterable<string, array{class-string, string, list<string>}>
     */
    public static function implementedContracts(): iterable
    {
        yield 'action' => [Action::class, '__invoke', [AttributeRequest::class]];

        yield 'middleware' => [Middleware::class, '__invoke', [AttributeRequest::class, Handler::class]];

        yield 'mvc module autoloaders' => [
            ModuleDefinitionInterface::class,
            'registerAutoloaders',
            [DiInterface::class],
        ];

        yield 'mvc module services' => [ModuleDefinitionInterface::class, 'registerServices', [DiInterface::class]];

        yield 'mvc provider' => [ServiceProviderInterface::class, 'register', [DiInterface::class]];

        yield 'provider' => [Provider::class, 'provide', [Collection::class]];

        yield 'responder' => [
            Responder::class,
            '__invoke',
            [RequestInterface::class, ResponseInterface::class, Payload::class],
        ];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function packagedStubs(): iterable
    {
        foreach (self::packagedNames() as $key => [$flavor, $name]) {
            // The project stubs render a whole application, not one artifact
            // class. ProjectStubsTest holds their contract. A fragment is not
            // a whole class: fragmentStubs() holds its contract.
            if (
                true === str_starts_with($name, Stub::PROJECT_PREFIX)
                || true === str_starts_with($name, Stub::FRAGMENT_PREFIX)
                // A view has no class.
                || true === str_starts_with($name, 'scaffold-view-')
                || true === str_starts_with($name, 'scaffold-volt-view-')
            ) {
                continue;
            }

            yield $key => [$flavor, $name];
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function viewStubs(): iterable
    {
        yield 'scaffold-view-index' => ['scaffold-view-index'];
        yield 'scaffold-view-new' => ['scaffold-view-new'];
        yield 'scaffold-view-edit' => ['scaffold-view-edit'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function voltViewStubs(): iterable
    {
        yield 'scaffold-volt-view-index' => ['scaffold-volt-view-index'];
        yield 'scaffold-volt-view-new' => ['scaffold-volt-view-new'];
        yield 'scaffold-volt-view-edit' => ['scaffold-volt-view-edit'];
    }

    /**
     * Every packaged stub that a project of one of FLAVORS renders: the
     * names of the list of each flavor. The key is the entry
     * (`<folder>/<file>`), so each file is in the result one time, also a
     * shared file that the list of each flavor names, or a file that two
     * names share. The name comes from the list, not from the file: the file
     * of two names is not a name.
     *
     * @return array<string, array{string, string}> The flavor and the name
     */
    private static function packagedNames(): array
    {
        $stubs = [];

        foreach (self::FLAVORS as $flavor) {
            $list = (new Catalog(Paths::stubs()))->list($flavor);

            foreach ($list->names() as $name) {
                $stubs[(string) $list->entry($name)] = [$flavor, $name];
            }
        }

        return $stubs;
    }

    /**
     * @dataProvider fragmentStubs
     */
    public function testAFragmentLeavesNoPlaceholder(string $flavor, string $name): void
    {
        $this->assertFalse(
            str_contains($this->render($flavor, $name), '{{'),
            sprintf("fragment '%s' left a placeholder unrendered", $name)
        );
    }

    /**
     * @dataProvider viewStubs
     */
    public function testAViewStubParsesAndLeavesNoPlaceholder(string $name): void
    {
        $rendered = $this->render('mvc', $name);

        $this->assertNotEmpty(token_get_all($rendered, TOKEN_PARSE));
        $this->assertFalse(str_contains($rendered, '{{'), sprintf("view '%s' left a placeholder unrendered", $name));
    }

    /**
     * A Volt view has [[ name ]] for crest, and keeps the {{ }} of Volt
     * (#85). It renders to a template that the Volt compiler compiles to PHP
     * that parses.
     *
     * @dataProvider voltViewStubs
     */
    public function testAVoltViewStubCompilesAndLeavesNoPlaceholder(string $name): void
    {
        $rendered = (new Stub(Paths::stubs(), 'mvc'))->render($name, self::REPLACEMENTS, '[[ ', ' ]]');

        $this->assertFalse(str_contains($rendered, '[['), sprintf("view '%s' left a placeholder unrendered", $name));
        $this->assertNotEmpty(token_get_all((new Compiler())->compileString($rendered), TOKEN_PARSE));
    }

    /**
     * The assertion that would have caught a framework rename. Alias forms are
     * covered: the capture stops before ` as `, so `Middleware as
     * MiddlewareContract` is checked as the class it actually names.
     *
     * An import in the namespace of the generated code names a class that
     * crest also generates, for example the base of a controller. It does not
     * exist here. testTheMvcControllerExtendsTheFrameworkController() holds
     * its contract.
     *
     * @dataProvider packagedStubs
     */
    public function testEveryImportResolves(string $flavor, string $name): void
    {
        $rendered = $this->render($flavor, $name);

        preg_match_all('/^use\s+(?!function\s|const\s)([\w\\\\]+)/m', $rendered, $matches);

        $this->assertNotEmpty($matches[1], sprintf("stub '%s' imports nothing", $name));

        foreach ($matches[1] as $import) {
            if (true === str_starts_with($import, self::REPLACEMENTS['namespace'] . '\\')) {
                continue;
            }

            $this->assertTrue(
                class_exists($import)
                || interface_exists($import)
                || trait_exists($import)
                || enum_exists($import),
                sprintf("stub '%s' imports %s, which does not exist", $name, $import)
            );
        }
    }

    /**
     * @param class-string $contract
     * @param list<string> $expected
     *
     * @dataProvider implementedContracts
     */
    public function testImplementedContractSignaturesAreUnchanged(
        string $contract,
        string $method,
        array $expected
    ): void {
        $actual = [];

        foreach ((new ReflectionMethod($contract, $method))->getParameters() as $parameter) {
            $type = $parameter->getType();

            $actual[] = $type instanceof ReflectionNamedType ? $type->getName() : (string) $type;
        }

        $this->assertSame(
            $expected,
            $actual,
            sprintf('%s::%s() changed shape; the stub that implements it has not', $contract, $method)
        );
    }

    /**
     * @dataProvider packagedStubs
     */
    public function testNoPlaceholderIsLeftUnrendered(string $flavor, string $name): void
    {
        $this->assertFalse(
            str_contains($this->render($flavor, $name), '{{'),
            sprintf("stub '%s' left a placeholder unrendered", $name)
        );
    }

    /**
     * @dataProvider packagedStubs
     */
    public function testRendersToParseablePhp(string $flavor, string $name): void
    {
        $rendered = $this->render($flavor, $name);

        try {
            // TOKEN_PARSE is what makes this a syntax check rather than a
            // tokenizer run: without it a malformed stub tokenizes happily.
            $this->assertNotEmpty(token_get_all($rendered, TOKEN_PARSE));
        } catch (ParseError $error) {
            $this->fail(
                sprintf("stub '%s' does not render to valid PHP: %s", $name, $error->getMessage())
            );
        }

        // Proves the class placeholder actually landed, rather than the file
        // merely happening to parse.
        $this->assertStringContainsString('class GeneratedArtifact', $rendered);
    }

    public function testTheAttributeFragmentCallsAMethodOfTheFramework(): void
    {
        // fragment-action-attribute writes $request->getAttributes()->get().
        $type = (new ReflectionMethod(AttributeRequest::class, 'getAttributes'))->getReturnType();

        $this->assertInstanceOf(ReflectionNamedType::class, $type);
        $this->assertTrue(
            method_exists($type->getName(), 'get'),
            sprintf('%s has no get(), which fragment-action-attribute calls', $type->getName())
        );
    }

    /**
     * The task stub imports the task class of the framework, and no other
     * test loads the task. A rename of Phalcon\Cli\Task, or a stub that no
     * longer extends it, fails here and not in the project of the developer.
     */
    public function testTheCliTaskExtendsTheFrameworkTask(): void
    {
        $namespace = 'Crest\\Tests\\Generated\\Cli';

        $this->makeScratchDirectory('stub-contracts');

        try {
            file_put_contents(
                $this->root . '/Task.php',
                (new Stub(Paths::stubs(), 'cli'))->render(
                    'task',
                    ['class' => 'GeneratedTask', 'namespace' => $namespace, 'task' => 'generated']
                )
            );

            require $this->root . '/Task.php';
        } finally {
            $this->removeScratchDirectory();
        }

        $task = $namespace . '\\GeneratedTask';

        $this->assertSame(Task::class, get_parent_class($task));
        $this->assertTrue((new ReflectionMethod($task, 'mainAction'))->isPublic());
    }

    /**
     * Micro makes a lazy handler with no arguments, and the handler gets its
     * services from the default container through Injectable (#17). A stub
     * that no longer extends it fails here.
     */
    public function testTheMicroHandlerExtendsInjectable(): void
    {
        $namespace = 'Crest\\Tests\\Generated\\Micro';

        $this->makeScratchDirectory('stub-contracts');

        try {
            file_put_contents(
                $this->root . '/Handler.php',
                (new Stub(Paths::stubs(), 'micro'))->render(
                    'handler',
                    ['class' => 'GeneratedHandler', 'namespace' => $namespace]
                )
            );

            require $this->root . '/Handler.php';
        } finally {
            $this->removeScratchDirectory();
        }

        $handler = $namespace . '\\GeneratedHandler';

        $this->assertSame(Injectable::class, get_parent_class($handler));
        $this->assertTrue((new ReflectionMethod($handler, 'index'))->isPublic());
    }

    /**
     * The controller stub imports only its base, a generated class, so no
     * other test checks what the two classes extend. Both are loaded here: a
     * rename of Phalcon\Mvc\Controller, or a base stub that no longer extends
     * it, fails here and not in the project of the developer.
     */
    public function testTheMvcControllerExtendsTheFrameworkController(): void
    {
        $namespace = 'Crest\\Tests\\Generated\\Mvc';
        $stub      = new Stub(Paths::stubs(), 'mvc');

        $this->makeScratchDirectory('stub-contracts');

        try {
            file_put_contents(
                $this->root . '/Base.php',
                $stub->render(
                    'controller-base',
                    ['class' => 'GeneratedBase', 'namespace' => $namespace . '\\Base']
                )
            );
            file_put_contents(
                $this->root . '/Controller.php',
                $stub->render(
                    'controller',
                    [
                        'base'          => 'GeneratedBase',
                        'baseNamespace' => $namespace . '\\Base',
                        'class'         => 'GeneratedController',
                        'namespace'     => $namespace,
                    ]
                )
            );

            require $this->root . '/Base.php';
            require $this->root . '/Controller.php';
        } finally {
            $this->removeScratchDirectory();
        }

        $base       = $namespace . '\\Base\\GeneratedBase';
        $controller = $namespace . '\\GeneratedController';

        $this->assertSame(Controller::class, get_parent_class($base));
        $this->assertSame($base, get_parent_class($controller));
        // ReflectionMethod and not method_exists(): the analyzer folds the
        // constant class name, and calls method_exists() always false.
        $this->assertTrue((new ReflectionMethod($controller, 'indexAction'))->isPublic());
    }

    /**
     * The model stub imports only its base, a generated class, so no other
     * test checks what the two classes extend. Both are loaded here: a
     * rename of Phalcon\Mvc\Model, or a base stub that no longer extends it,
     * fails here and not in the project of the developer.
     */
    public function testTheMvcModelExtendsTheFrameworkModel(): void
    {
        $namespace = 'Crest\\Tests\\Generated\\MvcModel';
        $stub      = new Stub(Paths::stubs(), 'mvc');
        $relation  = [
            'kind'       => 'belongs-to',
            'fields'     => ['id'],
            'class'      => '\\' . $namespace . '\\GeneratedModel',
            'referenced' => ['id'],
            'alias'      => 'Self',
            'key'        => 'belongsTo generated(id) -> generated(id)',
        ];
        $relations = '';

        // Both relation fragments go into the base. A fragment that does not
        // give valid PHP in initialize() fails the require below.
        foreach (['model-belongs-to', 'model-has-many'] as $fragment) {
            $relations .= $stub->render(
                Stub::FRAGMENT_PREFIX . $fragment,
                [
                    'alias'      => 'Self',
                    'class'      => '\\' . $namespace . '\\GeneratedModel',
                    'fields'     => "'id'",
                    'referenced' => "'id'",
                ]
            );
        }

        $this->makeScratchDirectory('stub-contracts');

        try {
            file_put_contents(
                $this->root . '/Base.php',
                $stub->render(
                    'model-base',
                    [
                        'aliases'    => PropertyNames::attributes(['id' => 'id'])
                            . RelationAliases::attributes([$relation]),
                        'aliasNote'  => PropertyNames::note(['id' => 'id']) . RelationAliases::note([$relation]),
                        'class'      => 'GeneratedModelBase',
                        'columnMap'  => $stub->render(
                            Stub::FRAGMENT_PREFIX . 'model-column-map',
                            ['pairs' => "            'id' => 'id',\n"]
                        ),
                        // The getter and the setter of #70 must be valid in the class.
                        'methods'    => $stub->render(
                            Stub::FRAGMENT_PREFIX . 'model-get-set',
                            ['method' => 'Id', 'property' => 'id', 'type' => 'int']
                        ),
                        'name'       => 'generated.generated',
                        'namespace'  => $namespace . '\\Base',
                        'properties' => "    public ?int \$id = null;\n",
                        'relations'  => $relations,
                        'schema'     => $stub->render(
                            Stub::FRAGMENT_PREFIX . 'model-schema',
                            ['schema' => "'generated'"]
                        ),
                        'table'      => 'generated',
                    ]
                )
            );
            file_put_contents(
                $this->root . '/Model.php',
                $stub->render(
                    'model',
                    [
                        'base'          => 'GeneratedModelBase',
                        'baseNamespace' => $namespace . '\\Base',
                        'class'         => 'GeneratedModel',
                        'namespace'     => $namespace,
                    ]
                )
            );

            require $this->root . '/Base.php';
            require $this->root . '/Model.php';
        } finally {
            $this->removeScratchDirectory();
        }

        $base  = $namespace . '\\Base\\GeneratedModelBase';
        $model = $namespace . '\\GeneratedModel';

        $this->assertSame(Model::class, get_parent_class($base));
        $this->assertSame($base, get_parent_class($model));
        $this->assertTrue((new ReflectionMethod($base, 'initialize'))->isPublic());

        // The generated attribute matches the constructor of RelationAlias.
        // PHPStan sees a string here, not a class-string, so the test gets
        // the class through initialize(), as the assertion above does.
        $class     = (new ReflectionMethod($base, 'initialize'))->getDeclaringClass();
        $attribute = $class->getAttributes(RelationAlias::class)[0]->newInstance();

        $this->assertSame('belongsTo generated(id) -> generated(id)', $attribute->key);
        $this->assertSame('Self', $attribute->alias);

        // The base has a public columnMap(), and the generated attribute
        // matches the constructor of PropertyName.
        $this->assertTrue((new ReflectionMethod($base, 'columnMap'))->isPublic());

        $property = $class->getAttributes(PropertyName::class)[0]->newInstance();

        $this->assertSame('id', $property->column);
        $this->assertSame('id', $property->name);
    }

    /**
     * The module stub declares a class that implements the interface of the
     * framework. The declaration fails when a signature does not match the
     * interface of v5 or v6. registerServices() must change the dispatcher
     * and the view that the providers of the project set (spec 3.4).
     */
    public function testTheMvcModuleSetsTheDispatcherAndTheViews(): void
    {
        $namespace = 'Crest\\Tests\\Generated\\MvcModule';

        $this->makeScratchDirectory('stub-contracts');

        try {
            file_put_contents(
                $this->root . '/Module.php',
                (new Stub(Paths::stubs(), 'mvc'))->render(
                    'module',
                    ['class' => 'Module', 'module' => 'admin', 'namespace' => $namespace]
                )
            );

            require $this->root . '/Module.php';

            $class      = $namespace . '\\Module';
            $dispatcher = new Dispatcher();
            $view       = new View();
            $container  = new Di();
            $container->setShared('dispatcher', $dispatcher);
            $container->setShared('view', $view);

            // Through the reflection of a method, as the model test does: the
            // analyzer looks for a literal class name, and this class exists
            // only at run time.
            $module = (new ReflectionMethod($class, 'registerServices'))->getDeclaringClass()->newInstance();

            if (false === $module instanceof ModuleDefinitionInterface) {
                $this->fail('the module does not implement ModuleDefinitionInterface');
            }

            $module->registerAutoloaders(null);
            $module->registerServices($container);

            $this->assertSame($namespace . '\\Controllers', $dispatcher->getDefaultNamespace());
            // Phalcon ends the folder with DIRECTORY_SEPARATOR.
            $this->assertSame(
                rtrim($this->root . '/views/', DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR,
                $view->getViewsDir()
            );
        } finally {
            // The first DI of the process is the default DI.
            Di::reset();
            $this->removeScratchDirectory();
        }
    }

    /**
     * The two form stubs declare classes that extend the form of the
     * framework. The declaration fails when a signature does not match the
     * form of v5 or v6.
     */
    public function testTheScaffoldFormExtendsTheFrameworkForm(): void
    {
        $namespace = 'Crest\\Tests\\Generated\\MvcForm';
        $stub      = new Stub(Paths::stubs(), 'mvc');

        $this->makeScratchDirectory('stub-contracts');

        try {
            file_put_contents(
                $this->root . '/Base.php',
                $stub->render(
                    'scaffold-form-base',
                    [
                        'class'     => 'GeneratedFormBase',
                        'command'   => 'make:scaffold generated',
                        'elements'  => '',
                        'imports'   => '',
                        'namespace' => $namespace . '\\Base',
                    ]
                )
            );
            file_put_contents(
                $this->root . '/Form.php',
                $stub->render(
                    'scaffold-form',
                    [
                        'base'          => 'GeneratedFormBase',
                        'baseNamespace' => $namespace . '\\Base',
                        'class'         => 'GeneratedForm',
                        'namespace'     => $namespace,
                    ]
                )
            );

            require $this->root . '/Base.php';
            require $this->root . '/Form.php';
        } finally {
            $this->removeScratchDirectory();
        }

        $base = $namespace . '\\Base\\GeneratedFormBase';
        $form = $namespace . '\\GeneratedForm';

        $this->assertSame(Form::class, get_parent_class($base));
        $this->assertSame($base, get_parent_class($form));

        foreach (['initialize', 'afterBind', 'getValue'] as $method) {
            $this->assertTrue((new ReflectionMethod($base, $method))->isPublic());
        }
    }

    private function render(string $flavor, string $name): string
    {
        return (new Stub(Paths::stubs(), $flavor))->render($name, self::REPLACEMENTS);
    }
}
