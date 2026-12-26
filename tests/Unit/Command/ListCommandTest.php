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

use Crest\Command\ListCommand;
use Crest\Commands;
use Crest\Console\Command\Command;
use Crest\Console\Output;
use Crest\Console\PackageVersion;
use Crest\Identity\Tool;
use Crest\Project\Exceptions\ConfigFileNotFound;
use Crest\Project\Exceptions\UnknownFlavor;
use Crest\Tests\Support\Console\FakeCommand;
use Crest\Tests\Support\InstalledPackages;
use Crest\Tests\Support\RunsACommandDirectly;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function array_keys;
use function file_put_contents;
use function in_array;
use function preg_quote;
use function strpos;

use const PHP_EOL;

final class ListCommandTest extends TestCase
{
    use InstalledPackages;
    use RunsACommandDirectly;
    use ScratchDirectory;

    /**
     * The commands that have no MVC or CLI version yet.
     */
    private const ADR_ONLY = [
        'container:list',
        'event:list',
        'make:action',
        'make:middleware',
        'make:responder',
        'route:list',
    ];

    /**
     * The commands that have a CLI and an MVC version, but no ADR version.
     */
    private const CLI_AND_MVC = ['make:model'];

    /**
     * The commands of the CLI flavor only.
     */
    private const CLI_ONLY = ['make:task'];

    /**
     * The project commands of each flavor.
     */
    private const EACH_FLAVOR = ['config:show', 'make:command', 'make:database', 'make:provider', 'stub:publish'];

    /**
     * The commands of the Micro flavor only.
     */
    private const MICRO_ONLY = ['make:handler'];

    /**
     * The commands that have no ADR or CLI version.
     */
    private const MVC_ONLY = ['make:controller', 'make:module', 'make:scaffold'];

    protected function setUp(): void
    {
        $this->captureStreams();
        $this->makeScratchDirectory('list', 'src');
    }

    protected function tearDown(): void
    {
        $this->uninstallPackages();

        $this->closeStreams();
        $this->removeScratchDirectory();
    }

    public function testACliProjectListsItsCommandsAndHidesTheAdrAndMvcOnes(): void
    {
        $this->writeCrestPhp("['flavor' => 'cli']");

        $this->listCommands();

        $output = $this->readStdout();

        foreach ([...self::ADR_ONLY, ...self::MICRO_ONLY, ...self::MVC_ONLY] as $name) {
            $this->assertDoesNotMatchRegularExpression($this->row($name), $output);
        }

        foreach ([...self::EACH_FLAVOR, ...self::CLI_AND_MVC, ...self::CLI_ONLY] as $name) {
            $this->assertMatchesRegularExpression($this->row($name), $output);
        }
    }

    public function testAMicroProjectListsItsCommandsAndHidesTheOthers(): void
    {
        $this->writeCrestPhp("['flavor' => 'micro']");

        $this->listCommands();

        $output = $this->readStdout();

        foreach ([...self::ADR_ONLY, ...self::CLI_ONLY, ...self::MVC_ONLY] as $name) {
            $this->assertDoesNotMatchRegularExpression($this->row($name), $output);
        }

        foreach ([...self::EACH_FLAVOR, ...self::CLI_AND_MVC, ...self::MICRO_ONLY] as $name) {
            $this->assertMatchesRegularExpression($this->row($name), $output);
        }
    }

    public function testAMissingConfigFileIsAnError(): void
    {
        $this->expectException(ConfigFileNotFound::class);
        $this->expectExceptionMessage($this->root . '/missing.php was not found');

        $this->listCommands(['--config', $this->root . '/missing.php']);
    }

    public function testAnAdrProjectListsEveryCommandButTheCliAndMvcOnes(): void
    {
        $this->writeCrestPhp("['flavor' => 'adr']");

        $this->listCommands();

        $output = $this->readStdout();

        $hidden = [...self::CLI_AND_MVC, ...self::CLI_ONLY, ...self::MICRO_ONLY, ...self::MVC_ONLY];

        foreach (array_keys(Commands::registry()->all()) as $name) {
            if (true === in_array($name, $hidden, true)) {
                $this->assertDoesNotMatchRegularExpression($this->row($name), $output);

                continue;
            }

            $this->assertMatchesRegularExpression($this->row($name), $output);
        }
    }

    public function testAnInvalidCrestPhpIsItsError(): void
    {
        $this->writeCrestPhp("['flavor' => 'x']");

        $this->expectException(UnknownFlavor::class);
        $this->expectExceptionMessage("unknown flavor 'x'");

        $this->listCommands();
    }

    public function testAnMvcProjectHidesTheAdrAndCliOnlyCommands(): void
    {
        $this->contribute('aaa:first', FakeCommand::class);
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $this->listCommands();

        $output = $this->readStdout();

        foreach ([...self::ADR_ONLY, ...self::CLI_ONLY, ...self::MICRO_ONLY] as $name) {
            $this->assertDoesNotMatchRegularExpression($this->row($name), $output);
        }

        // A command that is not a project command, a package command, the
        // project commands for all flavors, the commands for CLI and MVC, and
        // the MVC commands.
        $shown = [
            'aaa:first',
            'about',
            'list',
            'new',
            ...self::EACH_FLAVOR,
            ...self::CLI_AND_MVC,
            ...self::MVC_ONLY,
        ];

        foreach ($shown as $name) {
            $this->assertMatchesRegularExpression($this->row($name), $output);
        }
    }

    public function testBannerPrecedesTheTable(): void
    {
        $this->listCommands();

        $this->assertStringStartsWith(
            Output::MARK . ' ' . Tool::NAME . ' ' . PackageVersion::of(Tool::PACKAGE)
            . PHP_EOL . PHP_EOL
            . 'COMMAND',
            $this->readStdout()
        );
    }

    public function testCommandsAreSortedByName(): void
    {
        $this->listCommands();

        $output = $this->readStdout();

        $this->assertLessThan(strpos($output, 'make:action'), strpos($output, 'about'));
    }

    public function testContributedCommandsAreSortedInAmongTheSeededOnes(): void
    {
        // Discovery appends, so a contributed command arrives after every
        // seeded one no matter what it is called. Sorting is what puts it back
        // where a reader expects it - and the seeded names are already
        // alphabetical, so this is the only way to prove the sort happens.
        $this->contribute('aaa:first', FakeCommand::class);

        $this->listCommands();

        $output = $this->readStdout();

        $this->assertLessThan(strpos($output, 'about'), strpos($output, 'aaa:first'));
    }

    public function testDefinitionNamesItselfList(): void
    {
        $this->assertSame('list', (new ListCommand())->define()->getName());
    }

    public function testEveryRegisteredCommandIsListedWithItsDescription(): void
    {
        $status = $this->listCommands();

        $output = $this->readStdout();

        $this->assertSame(0, $status);

        foreach (Commands::registry()->all() as $name => $class) {
            $this->assertStringContainsString($name, $output);
            $this->assertStringContainsString((new $class())->define()->getDescription(), $output);
        }
    }

    public function testListsItselfToo(): void
    {
        // A command the user can run must appear in the listing, including
        // this one - otherwise `list` hides the very surface it documents.
        $this->listCommands();

        $this->assertStringContainsString('list', $this->readStdout());
    }

    public function testTheConfigOptionNamesTheProject(): void
    {
        file_put_contents($this->root . '/mvc.php', "<?php\n\nreturn ['flavor' => 'mvc'];\n");

        $this->listCommands(['--config', $this->root . '/mvc.php']);

        $this->assertDoesNotMatchRegularExpression($this->row('make:action'), $this->readStdout());
    }

    public function testTheWalkUpFromASubfolderFindsTheFlavor(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $this->handleDirectly(new ListCommand(), ['--directory', $this->root . '/src']);

        $this->assertDoesNotMatchRegularExpression($this->row('make:action'), $this->readStdout());
    }

    /**
     * Makes an installed package contribute one command.
     *
     * @param class-string<Command> $class
     */
    private function contribute(string $name, string $class): void
    {
        $this->installPackages($this->root . '/installed', [[Tool::KEY => ['commands' => [$name => $class]]]]);
    }

    /**
     * Runs `list` for the scratch folder. Without a crest.php there, the walk
     * up finds none: tests/_output is in /srv, which has no crest.php.
     *
     * @param list<string> $tokens
     */
    private function listCommands(array $tokens = []): int
    {
        return $this->handleDirectly(new ListCommand(), ['--directory', $this->root, ...$tokens]);
    }

    /**
     * The row of a command in the table: its name at the start of a line.
     */
    private function row(string $name): string
    {
        return '/^' . preg_quote($name, '/') . ' /m';
    }
}
