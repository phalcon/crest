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

use Crest\Command\Make\ActionCommand;
use Crest\Console\Input;
use Crest\Console\Kernel;
use Crest\Console\Output;
use Crest\Generator\Stub;
use Crest\Tests\Support\ADR\StubActionResolver;
use Crest\Tests\Support\GeneratesInAScratchProject;
use Crest\Tests\Support\RunsACommandDirectly;
use LogicException;
use Phalcon\ADR\Router\AttributeFilter;
use Phalcon\ADR\Router\Router;
use PHPUnit\Framework\TestCase;

use function class_exists;
use function dirname;
use function file_get_contents;
use function file_put_contents;
use function mkdir;

use const PHP_EOL;

final class ActionCommandTest extends TestCase
{
    use GeneratesInAScratchProject;
    use RunsACommandDirectly;

    protected function setUp(): void
    {
        $this->startScratchProject('make-action', 'src/Action');
        $this->writeCrestPhp("['flavor' => 'adr']");
    }

    protected function tearDown(): void
    {
        $this->endScratchProject();
    }

    public function testACrestPhpWithNoFlavorKeyIsMvc(): void
    {
        $this->writeCrestPhp();

        $this->assertSame(1, $this->runCommand(['GET', '/x']));
        $this->assertSame(
            "crest: make:action does not support the 'mvc' flavor of this project; it supports: adr" . PHP_EOL,
            $this->readStderr()
        );
    }

    public function testActionWithNoPlaceholdersDeclaresNoParams(): void
    {
        $this->runCommand(['GET', '/health']);

        $contents = (string) file_get_contents(
            $this->root . '/src/Action/Health/GetHealth.php'
        );

        $this->assertStringNotContainsString('params()', $contents);
    }

    public function testActionWithNoPlaceholdersHasNoAccessorBlock(): void
    {
        $this->runCommand(['GET', '/health']);

        $contents = (string) file_get_contents($this->root . '/src/Action/Health/GetHealth.php');

        $this->assertStringNotContainsString('getAttributes()', $contents);
        $this->assertStringContainsString(
            "    {\n        \$payload = Payload::success([]);",
            $contents
        );
    }

    public function testANamedStubIsRenderedInsteadOfTheResponderDefault(): void
    {
        // Resolved through the same stub lookup as everything else, so a
        // project that has run stub:publish can generate from its own copy.
        $this->publishStub('minimal', "<?php\n\n// {{ namespace }}\\{{ class }}\n");

        $status = $this->runCommand(['GET', '/health', '--stub=minimal']);

        $this->assertSame(0, $status);
        $this->assertSame(
            "<?php\n\n// App\Action\Health\GetHealth\n",
            (string) file_get_contents($this->root . '/src/Action/Health/GetHealth.php')
        );
    }

    public function testAnEmptyResponderWritesTheJsonAction(): void
    {
        // `--responder=` reads as absent, as `--stub=` does: the default json.
        $status = $this->runCommand(['GET', '/health', '--responder=']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            'use Phalcon\\Contracts\\ADR\\Responder\\Responder;',
            (string) file_get_contents($this->root . '/src/Action/Health/GetHealth.php')
        );
    }

    public function testAnEmptyStubOptionFallsBackToTheResponderDefault(): void
    {
        // `--stub=` is a shell mishap, not a request for a stub called ''. It
        // reads as absent, matching how optionString() treats every option.
        $status = $this->runCommand(['GET', '/health', '--stub=']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            'implements Action',
            (string) file_get_contents($this->root . '/src/Action/Health/GetHealth.php')
        );
    }

    public function testAnUnknownResponderInADirectCallIsAProgrammingError(): void
    {
        // Only the kernel applies the rules. A direct call skips them, so the
        // command finds the unknown name itself.
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage("responder 'xml' was not checked; make:action runs through the kernel");

        $this->handleDirectly(new ActionCommand(), ['GET', '/health', '--responder=xml', '--directory=' . $this->root]);
    }

    public function testAPublishedAttributeFragmentIsUsed(): void
    {
        // The project copy wins, one line for each attribute.
        $this->publishStub(Stub::FRAGMENT_PREFIX . 'action-attribute', "        // read {{ name }}\n");

        $this->runCommand(['GET', '/company/users/{id}/{userId}']);

        $contents = (string) file_get_contents($this->root . '/src/Action/Company/Users/GetCompanyUsers.php');

        $this->assertStringContainsString("        // read id\n        // read userId\n\n", $contents);
    }

    public function testAResponderInCapitalsWritesTheJsonAction(): void
    {
        $status = $this->runCommand(['GET', '/health', '--responder=JSON']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            'use Phalcon\\Contracts\\ADR\\Responder\\Responder;',
            (string) file_get_contents($this->root . '/src/Action/Health/GetHealth.php')
        );
    }

    public function testAStubThatDoesNotExistIsReported(): void
    {
        $status = $this->runCommand(['GET', '/health', '--stub=nope']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("stub 'adr/nope' not found", $this->readStderr());
    }

    public function testAttributeAccessorsAreSeparatedFromTheBodyByABlankLine(): void
    {
        $this->runCommand(['GET', '/company/users/{id}/{userId}']);

        $contents = (string) file_get_contents(
            $this->root . '/src/Action/Company/Users/GetCompanyUsers.php'
        );

        // Exact block: one accessor per placeholder, then a single blank line
        // before the body the stub already carries.
        $expected = "        \$id = \$request->getAttributes()->get('id');\n"
            . "        \$userId = \$request->getAttributes()->get('userId');\n"
            . "\n"
            . '        $payload = Payload::success([]);';

        $this->assertStringContainsString($expected, $contents);
    }

    public function testCreatedPathAndRouteAreReported(): void
    {
        $this->runCommand(['GET', '/company/all']);

        $output = $this->readStdout();

        $this->assertStringContainsString(
            'Created ' . $this->root . '/src/Action/Company/All/GetCompanyAll.php',
            $output
        );
        $this->assertStringContainsString('Answers GET /company/all', $output);
    }

    public function testDefinitionNamesItselfMakeAction(): void
    {
        $this->assertSame('make:action', (new ActionCommand())->define()->getName());
    }

    public function testForceOverwritesAnExistingAction(): void
    {
        $this->runCommand(['GET', '/health']);
        file_put_contents($this->root . '/src/Action/Health/GetHealth.php', 'stale');

        $status = $this->runCommand(['GET', '/health', '--force']);

        $this->assertSame(0, $status);
        $this->assertStringNotContainsString(
            'stale',
            (string) file_get_contents($this->root . '/src/Action/Health/GetHealth.php')
        );
    }

    public function testGeneratedActionIsTheOnlyClassThatAnswersItsRoute(): void
    {
        // One path names exactly one class, so nothing can shadow what is
        // generated. This replaces the old candidate warning, which existed
        // only because the router used to try several class shapes per path.
        $this->runCommand(['GET', '/company/all']);

        $router = new Router();
        $router->setBaseNamespace('App\Action');

        $this->assertSame(
            '/company/all',
            $router->pathFor('App\Action\Company\All\GetCompanyAll')
        );
    }

    public function testMethodArgumentIsRequired(): void
    {
        $status = $this->runCommand([]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("missing required argument 'method'", $this->readStderr());
    }

    public function testParamsAreDeclaredInPathOrder(): void
    {
        $this->runCommand(['GET', '/company/users/{id}/{userId}']);

        $contents = (string) file_get_contents(
            $this->root . '/src/Action/Company/Users/GetCompanyUsers.php'
        );

        // Declaration order matches path order, so the accessors and the
        // constraints line up with the segments they describe.
        $this->assertStringContainsString(
            "            'id' => ['type' => 'string'],\n"
            . "            'userId' => ['type' => 'string'],",
            $contents
        );
    }

    public function testPathArgumentIsRequired(): void
    {
        $status = $this->runCommand(['GET']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("missing required argument 'path'", $this->readStderr());
    }

    public function testPlaceholderPathGeneratesTheResourceAction(): void
    {
        $status = $this->runCommand(['GET', '/company/{id}']);

        $this->assertSame(0, $status);
        $this->assertFileExists($this->root . '/src/Action/Company/GetCompany.php');
    }

    public function testPlaceholdersProduceAParamsDeclaration(): void
    {
        $this->runCommand(['GET', '/album/edit/{id}']);

        $contents = (string) file_get_contents(
            $this->root . '/src/Action/Album/Edit/GetAlbumEdit.php'
        );

        // Asserted whole, through to the closing brace, because the block is
        // built by concatenation - a substring check lets a dropped line or a
        // missing separator through, and this is generated code nobody reviews.
        $expected = "    }\n"
            . "\n"
            . "    /**\n"
            . "     * Trailing route attributes, in path order. Constrains, casts and\n"
            . "     * converts them after the route has matched.\n"
            . "     */\n"
            . "    public static function params(): array\n"
            . "    {\n"
            . "        return [\n"
            . "            'id' => ['type' => 'string'],\n"
            . "        ];\n"
            . "    }\n"
            . '}';

        $this->assertStringContainsString($expected, $contents);
    }

    public function testRefusesToOverwriteWithoutForce(): void
    {
        $this->runCommand(['GET', '/health']);

        $status = $this->runCommand(['GET', '/health']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('already exists', $this->readStderr());
    }

    public function testResponderNameIsCaseInsensitive(): void
    {
        $status = $this->runCommand(['GET', '/privacy', '--responder', 'VIEW']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            'ViewResponder $responder',
            (string) file_get_contents($this->root . '/src/Action/Privacy/GetPrivacy.php')
        );
    }

    public function testRootRouteGetsTheIndexTemplate(): void
    {
        $this->runCommand(['GET', '/', '--responder=view']);

        $contents = (string) file_get_contents($this->root . '/src/Action/Get.php');

        $this->assertStringContainsString("withTemplate('index/index')", $contents);
    }

    public function testStaticTwoSegmentPathWritesTheOperationAction(): void
    {
        $status = $this->runCommand(['GET', '/company/all']);

        $file = $this->root . '/src/Action/Company/All/GetCompanyAll.php';

        $this->assertSame(0, $status);
        $this->assertFileExists($file);

        $contents = (string) file_get_contents($file);

        $this->assertStringContainsString('namespace App\Action\Company\All;', $contents);
        $this->assertStringContainsString('final class GetCompanyAll implements Action', $contents);
        $this->assertStringContainsString('Responder $responder', $contents);
    }

    public function testStubAndResponderTogetherAreRejected(): void
    {
        $this->publishStub('minimal', 'x');

        $status = $this->runCommand(['GET', '/health', '--stub=minimal', '--responder=view']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            'crest: pass --stub or --responder, not both',
            $this->readStderr()
        );
    }

    public function testTemplateOptionGivesItsDefaultAsTheOtherOptionsDo(): void
    {
        $option = (new ActionCommand())->define()->findOption('template');

        $this->assertSame('Template the view responder renders. Default: <path>/index', $option?->description);
    }

    public function testTemplateOptionReplacesTheDerivedName(): void
    {
        $status = $this->runCommand(
            ['GET', '/company/all', '--responder=view', '--template=shared/table']
        );

        $contents = (string) file_get_contents(
            $this->root . '/src/Action/Company/All/GetCompanyAll.php'
        );

        $this->assertSame(0, $status);
        $this->assertStringContainsString("withTemplate('shared/table')", $contents);
        $this->assertStringNotContainsString('company/all/index', $contents);
        $this->assertStringContainsString('    shared/table', $this->readStdout());
    }

    public function testTheFrameworkReadsTheGeneratedParams(): void
    {
        // The params() entries are the schema of the framework, written by
        // fragment stubs. The filter of the framework must read them.
        $this->runCommand(['GET', '/contract/filter/{id}']);

        require_once $this->root . '/src/Action/Contract/Filter/GetContractFilter.php';

        $class = $this->declaredClass('App\Action\Contract\Filter\GetContractFilter');

        $this->assertSame(['id' => '5'], (new AttributeFilter())->filter($class, ['5']));
    }

    public function testTheJsonResponderReportsNoTemplate(): void
    {
        $this->runCommand(['GET', '/company/all']);

        $this->assertStringNotContainsString('Nothing renders it yet', $this->readStdout());
    }

    public function testTheTargetClassComesFromTheResolver(): void
    {
        // `/company/all` would normally name App\Action\Company\All\GetCompanyAll.
        // Nothing crest could derive turns it into this, so the file landing here
        // proves the class name was asked for rather than computed - and the
        // recorded call proves what it was asked.
        $resolver = new StubActionResolver('App\Action\Totally\Elsewhere\Surprise');
        $command  = new ActionCommand($resolver);

        $status = $command->handle(
            new Input(
                'make:action',
                $command->define()
                    ->merge(Kernel::globals())
                    ->bind(['GET', '/company/all', '--directory', $this->root])
            ),
            new Output($this->stdout, $this->stderr, false)
        );

        $this->assertSame(0, $status);
        $this->assertFileExists($this->root . '/src/Action/Totally/Elsewhere/Surprise.php');
        $this->assertSame([['App\Action', 'GET', '/company/all']], $resolver->calls);
    }

    public function testTheViewResponderReportsTheTemplateItAsksFor(): void
    {
        // The action is inert until the template exists, and crest does not
        // write it: Renderer::render() takes a name, so only the project's
        // renderer knows where it lives.
        $this->runCommand(['GET', '/company/all', '--responder=view']);

        // Asserted whole: each blank line and each text line is a separate call.
        $expected = 'Answers GET /company/all' . PHP_EOL
            . PHP_EOL
            . 'Nothing renders it yet. The responder asks for this template:' . PHP_EOL
            . PHP_EOL
            . '    company/all/index' . PHP_EOL
            . PHP_EOL
            . 'Create it wherever your renderer looks. Renderer::render() takes a name, not a path, '
            . 'so the directory and the extension belong to the renderer rather than to crest.' . PHP_EOL;

        $this->assertStringEndsWith($expected, $this->readStdout());
    }

    public function testUnknownResponderIsRejected(): void
    {
        $status = $this->runCommand(['GET', '/health', '--responder', 'xml']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            "unknown responder 'xml'; expected json or view",
            $this->readStderr()
        );
    }

    public function testViewResponderUsesTheViewStub(): void
    {
        $status = $this->runCommand(['GET', '/privacy', '--responder=view']);

        $contents = (string) file_get_contents($this->root . '/src/Action/Privacy/GetPrivacy.php');

        $this->assertSame(0, $status);
        $this->assertStringContainsString('ViewResponder $responder', $contents);
        $this->assertStringContainsString("withTemplate('privacy/index')", $contents);
    }

    public function testViewTemplateStripsPlaceholderBraces(): void
    {
        $this->runCommand(['GET', '/company/{id}', '--responder=view']);

        $contents = (string) file_get_contents($this->root . '/src/Action/Company/GetCompany.php');

        // Braces must not survive into the template name: dropping either
        // str_replace would leave 'company/{id/index' or 'company/id}/index'.
        $this->assertStringContainsString("withTemplate('company/id/index')", $contents);
    }

    public function testWritesTheAttributeAccessorForPlaceholders(): void
    {
        $this->runCommand(['GET', '/company/{id}']);

        $contents = (string) file_get_contents($this->root . '/src/Action/Company/GetCompany.php');

        $this->assertStringContainsString("\$id = \$request->getAttributes()->get('id');", $contents);
    }

    /**
     * A class that the test has loaded. Stops the test when it is not there.
     *
     * @return class-string
     */
    private function declaredClass(string $class): string
    {
        if (false === class_exists($class)) {
            $this->fail($class . ' was not declared');
        }

        return $class;
    }

    /**
     * Writes a stub into the project override directory, where stub:publish puts
     * them and Stub::resolve() looks first.
     */
    private function publishStub(string $name, string $contents): void
    {
        $path = Stub::overridePath($this->root, 'adr', $name);

        mkdir(dirname($path), 0o775, true);
        file_put_contents($path, $contents);
    }

    /**
     * @param list<string> $arguments
     */
    private function runCommand(array $arguments): int
    {
        return $this->runProjectCommand('make:action', ActionCommand::class, $arguments);
    }
}
