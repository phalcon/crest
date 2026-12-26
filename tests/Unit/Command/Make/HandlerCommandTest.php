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

use Crest\Command\Make\HandlerCommand;
use Crest\Tests\Support\GeneratesInAScratchProject;
use PHPUnit\Framework\TestCase;

use function file_get_contents;
use function file_put_contents;

use const PHP_EOL;

/**
 * make:handler writes a handler of a Phalcon Micro application (#17), and
 * prints the collection that mounts it in routes() of the front. A name
 * with the suffix two times, or with only the suffix, stops before any
 * write.
 */
final class HandlerCommandTest extends TestCase
{
    use GeneratesInAScratchProject;

    private const HANDLER = '/src/Handlers/UserProfilesHandler.php';

    protected function setUp(): void
    {
        $this->startScratchProject('make-handler');
        $this->writeCrestPhp("['flavor' => 'micro']");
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
        yield 'another case' => ['Usershandler', 'UsershandlerHandler'];
        yield 'all uppercase' => ['UsersHANDLER', 'UsersHANDLERHandler'];
        yield 'typed two times' => ['UsersHandlerHandler', 'UsersHandlerHandler'];
    }

    /**
     * The name as typed, and the class that it gives: only the suffix, so
     * no name is left without it.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function onlyTheSuffix(): iterable
    {
        yield 'the suffix' => ['Handler', 'Handler'];
        yield 'the suffix in lower case' => ['handler', 'handlerHandler'];
        yield 'the suffix two times' => ['HandlerHandler', 'HandlerHandler'];
    }

    /**
     * The name as typed, and the prefix of the handler.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function prefixes(): iterable
    {
        yield 'one word' => ['Users', '/users'];
        yield 'a lowercase first letter' => ['users', '/users'];
        yield 'an acronym' => ['APIKeys', '/a-p-i-keys'];
        yield 'an underscore' => ['Send_Emails', '/send_-emails'];
    }

    public function testADeclaredHandlerPathIsUsed(): void
    {
        // A project that keeps its classes in app/.
        $this->writeComposerJson(['Shop\\' => 'app/']);
        $this->writeCrestPhp("['flavor' => 'micro', 'paths' => ['handler' => 'app/Endpoints']]");

        $status = $this->runCommand(['Users']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            "namespace Shop\\Endpoints;\n",
            (string) file_get_contents($this->root . '/app/Endpoints/UsersHandler.php')
        );
        $this->assertStringContainsString(
            '        ->setHandler(\\Shop\\Endpoints\\UsersHandler::class, true)' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testALowercaseNameWritesItsClass(): void
    {
        // Micro calls the class by its name: no dispatcher makes the class
        // from the prefix.
        $status = $this->runCommand(['users']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            'final class usersHandler extends Injectable',
            (string) file_get_contents($this->root . '/src/Handlers/usersHandler.php')
        );
    }

    public function testAnMvcProjectGetsTheFlavorError(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $status = $this->runCommand(['Users']);

        $this->assertSame(1, $status);
        $this->assertSame(
            "crest: make:handler does not support the 'mvc' flavor of this project; it supports: micro" . PHP_EOL,
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/src/Handlers');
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
            "crest: '" . $name . "' gives " . $class . ", with 'Handler' twice; type the name without 'Handler'"
            . PHP_EOL,
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/src/Handlers');
    }

    public function testDefinitionNamesItself(): void
    {
        $definition = (new HandlerCommand())->define();

        $this->assertSame('make:handler', $definition->getName());
        $this->assertSame('Create a handler', $definition->getDescription());
    }

    public function testForceOverwritesAnExistingFile(): void
    {
        $this->runCommand(['UserProfiles']);
        file_put_contents($this->root . self::HANDLER, 'stale');

        $status = $this->runCommand(['UserProfiles', '--force']);

        $this->assertSame(0, $status);
        $this->assertSame($this->wholeHandler(), (string) file_get_contents($this->root . self::HANDLER));
    }

    public function testNameArgumentIsRequired(): void
    {
        $status = $this->runCommand([]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("missing required argument 'name'", $this->readStderr());
    }

    /**
     * @dataProvider onlyTheSuffix
     */
    public function testOnlyTheSuffixStopsTheCommand(string $name, string $class): void
    {
        // Handler alone would get the prefix /, the route of IndexHandler.
        // "Type the name without 'Handler'" would leave nothing to type.
        $status = $this->runCommand([$name]);

        $this->assertSame(1, $status);
        $this->assertSame(
            "crest: '" . $name . "' gives " . $class . ", with no name before 'Handler'; type a name like 'Users'"
            . PHP_EOL,
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/src/Handlers');
    }

    public function testRefusesToOverwriteWithoutForce(): void
    {
        $this->runCommand(['UserProfiles']);
        file_put_contents($this->root . self::HANDLER, 'mine');

        $status = $this->runCommand(['UserProfiles']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('already exists', $this->readStderr());
        $this->assertSame('mine', (string) file_get_contents($this->root . self::HANDLER));
    }

    public function testTheFirstRunWritesTheHandlerAndTheGuidance(): void
    {
        // Asserted whole: the guidance is the entry that the developer
        // copies, and the blank lines around it are part of it.
        $status = $this->runCommand(['UserProfiles']);

        $expected = 'Created ' . $this->root . self::HANDLER . PHP_EOL
            . 'Nothing mounts it yet. Add its collection to routes() in your front controller:' . PHP_EOL
            . PHP_EOL
            . '    (new Collection())' . PHP_EOL
            . '        ->setHandler(\\App\\Handlers\\UserProfilesHandler::class, true)' . PHP_EOL
            . "        ->setPrefix('/user-profiles')" . PHP_EOL
            . "        ->get('/', 'index')," . PHP_EOL
            . PHP_EOL
            . 'Then GET /user-profiles runs index(). The project has no views, so the handler returns '
            . 'its response.' . PHP_EOL
            . PHP_EOL
            . 'In a project with another front controller, mount the collection with $app->mount().' . PHP_EOL;

        $this->assertSame(0, $status);
        $this->assertSame($expected, $this->readStdout());
    }

    /**
     * @dataProvider prefixes
     */
    public function testTheGuidanceNamesThePrefix(string $name, string $prefix): void
    {
        $status = $this->runCommand([$name]);

        $output = $this->readStdout();

        $this->assertSame(0, $status);
        $this->assertStringContainsString("        ->setPrefix('" . $prefix . "')" . PHP_EOL, $output);
        $this->assertStringContainsString('Then GET ' . $prefix . ' runs index().', $output);
    }

    public function testTheSuffixIsNotDoubledWhenTheUserSuppliesIt(): void
    {
        $status = $this->runCommand(['UsersHandler']);

        $this->assertSame(0, $status);
        $this->assertFileExists($this->root . '/src/Handlers/UsersHandler.php');
        $this->assertFileDoesNotExist($this->root . '/src/Handlers/UsersHandlerHandler.php');
    }

    public function testTheWholeHandlerIsRendered(): void
    {
        // Asserted whole: this is generated code that nobody reviews.
        $this->runCommand(['UserProfiles']);

        $this->assertSame($this->wholeHandler(), (string) file_get_contents($this->root . self::HANDLER));
    }

    /**
     * @param list<string> $arguments
     */
    private function runCommand(array $arguments): int
    {
        return $this->runProjectCommand('make:handler', HandlerCommand::class, $arguments);
    }

    private function wholeHandler(): string
    {
        return "<?php\n"
            . "\n"
            . "declare(strict_types=1);\n"
            . "\n"
            . "namespace App\\Handlers;\n"
            . "\n"
            . "use Phalcon\\Di\\Injectable;\n"
            . "use Phalcon\\Http\\ResponseInterface;\n"
            . "\n"
            . "/**\n"
            . " * Micro calls this handler when routes() of the front mounts it. Its\n"
            . " * services come from the default container, which the front sets.\n"
            . " */\n"
            . "final class UserProfilesHandler extends Injectable\n"
            . "{\n"
            . "    public function index(): ResponseInterface\n"
            . "    {\n"
            . "        return \$this->response->setJsonContent(['status' => 'ok']);\n"
            . "    }\n"
            . "}\n";
    }
}
