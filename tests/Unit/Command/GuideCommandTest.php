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
use Crest\Command\GuideCommand;
use Crest\Command\Make\ActionCommand;
use Crest\Console\CommandLine;
use Crest\HandOff;
use Crest\Project\Config;
use Crest\Tests\Support\RunsACommandDirectly;
use Crest\Tests\Support\RunsThroughTheKernel;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function array_slice;
use function chdir;
use function explode;
use function fclose;
use function getcwd;
use function getenv;
use function is_resource;
use function mkdir;
use function preg_match;
use function proc_close;
use function proc_open;
use function putenv;
use function rtrim;
use function stream_get_contents;

use const PHP_EOL;
use const PHP_OS_FAMILY;

final class GuideCommandTest extends TestCase
{
    use RunsACommandDirectly;
    use RunsThroughTheKernel;
    use ScratchDirectory;

    private mixed $argv = null;

    private string $cwd = '';

    /**
     * @var array<string, false|string>
     */
    private array $variables = [];

    protected function setUp(): void
    {
        $this->captureStreams();
        $this->makeScratchDirectory('guide');

        $this->argv = $_SERVER['argv'] ?? [];
        $this->cwd  = (string) getcwd();
        foreach ([HandOff::VARIABLE, HandOff::ROOT_VARIABLE] as $name) {
            $this->variables[$name] = getenv($name);
            putenv($name);
        }

        $_SERVER['argv'] = ['crest'];
    }

    protected function tearDown(): void
    {
        chdir($this->cwd);

        $_SERVER['argv'] = $this->argv;
        foreach ($this->variables as $name => $value) {
            putenv(false === $value ? $name : $name . '=' . $value);
        }

        $this->closeStreams();
        $this->removeScratchDirectory();
    }

    public function testABadProjectNameIsAskedAgain(): void
    {
        $this->assertSame(0, $this->guide("new\nmy app\nmy-app\n"));
        $this->assertStringContainsString("'my app' is not a usable project name", $this->readStderr());
        $this->assertStringContainsString('    crest new my-app' . PHP_EOL, $this->readStdout());
    }

    public function testACommandWithoutTheMarkerAsksNoTables(): void
    {
        $this->writeCrestPhp("['flavor' => 'adr']");

        $status = $this->guideWithTables(
            "make:action\nGET\n/health\n\n",
            fn (Config $config): array => $this->fail('make:action has no table')
        );

        $this->assertSame(0, $status);
        $this->assertStringContainsString('    crest make:action GET /health' . PHP_EOL, $this->readStdout());
    }

    public function testAFolderWithComposerJsonDefaultsToExisting(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);

        $this->assertSame(0, $this->guide("\n"));
        $this->assertSame(
            PHP_EOL
            . 'Run this command in ' . $this->root . ':' . PHP_EOL
            . PHP_EOL
            . '    crest init' . PHP_EOL
            . PHP_EOL
            . 'crest init asks for the values that it cannot find in the project.' . PHP_EOL,
            $this->readStdout()
        );
        $this->assertStringContainsString(
            'A new project or a project that exists? (new, existing) [existing]: ',
            $this->readStderr()
        );
    }

    public function testAFolderWithoutComposerJsonDefaultsToNew(): void
    {
        $this->assertSame(0, $this->guide("\nmy-app\n"));
        $this->assertStringContainsString('    crest new my-app' . PHP_EOL, $this->readStdout());
    }

    public function testAnAdrProjectShowsOnlyTheAdrCommands(): void
    {
        $this->writeCrestPhp("['flavor' => 'adr']");

        $this->assertSame(0, $this->guide("make:action\nGET\n/health\n\n"));
        $this->assertSame(
            'Project: ' . $this->root . ' (flavor: adr)' . PHP_EOL
            . PHP_EOL
            . 'Run this command in ' . $this->root . ':' . PHP_EOL
            . PHP_EOL
            . '    crest make:action GET /health' . PHP_EOL
            . PHP_EOL,
            $this->readStdout()
        );

        $stderr = $this->readStderr();

        $this->assertStringContainsString('make:action', $stderr);
        $this->assertStringNotContainsString('make:model', $stderr);
    }

    public function testANewProjectGivesCrestNew(): void
    {
        $this->assertSame(0, $this->guide("new\nmy-app\n"));
        $this->assertSame(
            PHP_EOL
            . 'Run this command in ' . $this->root . ':' . PHP_EOL
            . PHP_EOL
            . '    crest new my-app' . PHP_EOL
            . PHP_EOL
            . 'crest new asks for the flavor, the versions, the database and the other values.' . PHP_EOL,
            $this->readStdout()
        );
        $this->assertStringContainsString('Project name: ', $this->readStderr());
    }

    public function testAnMvcProjectShowsOnlyTheMvcCommands(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $this->assertSame(0, $this->guide("make:model\ninvoices\n\n"));
        $this->assertStringContainsString('    crest make:model invoices' . PHP_EOL, $this->readStdout());
        $this->assertStringNotContainsString('make:action', $this->readStderr());
    }

    public function testAPickedOptionIsInTheCommand(): void
    {
        $this->writeCrestPhp("['flavor' => 'adr']");
        $this->answers("make:action\nGET\n/company/{id}\n4\n");

        $status = $this->handleDirectly(
            new GuideCommand(new CommandLine(false)),
            ['--directory=' . $this->root],
            true
        );

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            "    crest make:action --force GET '/company/{id}'" . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testARuleThatTheOptionsCannotFixStopsGuide(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        // No table, no option, then the same options again.
        $this->assertSame(1, $this->guide("make:model\n\n\n\n"));
        $this->assertStringEndsWith('crest: give <table> or --all' . PHP_EOL, $this->readStderr());
        $this->assertStringNotContainsString('crest make:model', $this->readStdout());
    }

    public function testARunThatIsNotInteractiveStops(): void
    {
        $this->assertSame(1, $this->guide('', [], false));
        $this->assertSame(
            'crest: guide asks questions; run it in a terminal, without --no-interaction' . PHP_EOL,
            $this->readStderr()
        );
        $this->assertSame('', $this->readStdout());
    }

    public function testATableNameWithASpaceIsQuoted(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $tables = static fn (Config $config): array => ['order items'];

        $this->assertSame(0, $this->guideWithTables("make:model\n1\n\n", $tables));
        $this->assertStringContainsString("    crest make:model 'order items'" . PHP_EOL, $this->readStdout());
    }

    public function testATableReadErrorGivesTheTextQuestion(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $status = $this->guideWithTables(
            "make:model\ninvoices\n\n",
            static fn (Config $config): array => throw new RuntimeException('no db')
        );

        $this->assertSame(0, $status);
        $this->assertStringContainsString('The tables cannot be read: no db' . PHP_EOL, $this->readStderr());
        $this->assertStringContainsString('    crest make:model invoices' . PHP_EOL, $this->readStdout());
    }

    public function testAWindowsLineWithADoubleQuoteGetsANote(): void
    {
        $this->writeCrestPhp("['flavor' => 'adr']");
        $this->answers("make:action\nGET\n/a\"b\n\n");

        $status = $this->handleDirectly(
            new GuideCommand(new CommandLine(true)),
            ['--directory=' . $this->root],
            true
        );

        $this->assertSame(0, $status);
        $this->assertStringEndsWith(
            '    crest make:action GET "/a\\"b"' . PHP_EOL
            . PHP_EOL
            . 'A value has a ": check the quotes for your shell.' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testMakeDatabaseOffersTheDrivers(): void
    {
        $this->writeCrestPhp("['flavor' => 'adr']");

        $this->assertSame(0, $this->guide("make:database\nSQLite\n\n"));
        $this->assertStringContainsString('(mariadb, mysql, pgsql, sqlite): ', $this->readStderr());
        $this->assertStringContainsString('    crest make:database sqlite' . PHP_EOL, $this->readStdout());
    }

    public function testMakeModelOffersTheTables(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $status = $this->guideWithTables(
            "make:model\n2\n\n",
            static fn (Config $config): array => ['invoices', 'users']
        );

        $this->assertSame(0, $status);
        $this->assertStringContainsString('  [2] users' . PHP_EOL, $this->readStderr());
        $this->assertStringContainsString('    crest make:model users' . PHP_EOL, $this->readStdout());
    }

    public function testMakeModelWithNoTableAndNoAllAsksTheOptionsAgain(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $this->assertSame(0, $this->guide("make:model\n\n\n1\n"));
        $this->assertStringContainsString('give <table> or --all' . PHP_EOL, $this->readStderr());
        $this->assertStringContainsString('    crest make:model --all' . PHP_EOL, $this->readStdout());
    }

    public function testNoInteractionStops(): void
    {
        $this->assertSame(1, $this->guide("new\nmy-app\n", ['--no-interaction']));
        $this->assertSame(
            'crest: guide asks questions; run it in a terminal, without --no-interaction' . PHP_EOL,
            $this->readStderr()
        );
    }

    public function testNoTablesGivesTheTextQuestion(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $tables = static fn (Config $config): array => [];

        $this->assertSame(0, $this->guideWithTables("make:model\ninvoices\n\n", $tables));
        $this->assertStringContainsString('The database has no tables.' . PHP_EOL, $this->readStderr());
        $this->assertStringContainsString('    crest make:model invoices' . PHP_EOL, $this->readStdout());
    }

    public function testTheHelpSaysThatTheTablesBootTheProject(): void
    {
        $this->assertStringContainsString(
            'To show the tables for make:model, make:repository and make:scaffold, it boots the project and reads '
            . 'the database, as make:model does.',
            (new GuideCommand())->define()->getHelp()
        );
    }

    public function testTheLauncherGivesDotCrest(): void
    {
        putenv(HandOff::ROOT_VARIABLE . '=/home/me/app');
        $this->writeCrestPhp("['flavor' => 'adr']");

        $this->assertSame(0, $this->guide("make:action\nGET\n/health\n\n"));
        $this->assertStringContainsString('    ./crest make:action GET /health' . PHP_EOL, $this->readStdout());
    }

    public function testThePrintedCommandHasNoPathOptions(): void
    {
        $this->writeCrestPhp("['flavor' => 'adr']");

        $this->assertSame(0, $this->guide("make:action\nGET\n/health\n\n", ['--config=' . $this->root . '/crest.php']));

        $line = $this->resultLine();

        $this->assertStringNotContainsString('--directory', $line);
        $this->assertStringNotContainsString('--config', $line);
    }

    public function testThePrintedMakeActionCommandRuns(): void
    {
        if ('Windows' === PHP_OS_FAMILY) {
            $this->markTestSkipped('The test gives the line to the POSIX sh.');
        }

        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp("['flavor' => 'adr']");
        mkdir($this->root . '/src/Action', 0o775, true);

        $this->assertSame(0, $this->guide("make:action\nGET\n/health\n\n"));

        $tokens = $this->shellTokens($this->resultLine());

        $this->assertSame(['crest', 'make:action'], array_slice($tokens, 0, 2));

        $this->closeStreams();
        $this->captureStreams();

        $status = $this->runThroughKernel(
            'make:action',
            ActionCommand::class,
            [...array_slice($tokens, 2), '--directory=' . $this->root]
        );

        $this->assertSame(0, $status, $this->readStderr());
        $this->assertFileExists($this->root . '/src/Action/Health/GetHealth.php');
    }

    public function testTheQuestionsGoToStderrAndTheResultToStdout(): void
    {
        $this->writeCrestPhp("['flavor' => 'adr']");

        $this->assertSame(0, $this->guide("make:action\nGET\n/health\n\n"));

        $stdout = $this->readStdout();
        $stderr = $this->readStderr();

        foreach (['What do you want to do?', '  [1] ', 'method', 'Change any options?'] as $text) {
            $this->assertStringNotContainsString($text, $stdout);
            $this->assertStringContainsString($text, $stderr);
        }
    }

    public function testTheTypedNameStartsTheCommand(): void
    {
        $_SERVER['argv'] = ['vendor/bin/crest', 'guide'];

        $this->assertSame(0, $this->guide("new\nmy-app\n"));
        $this->assertStringContainsString('    vendor/bin/crest new my-app' . PHP_EOL, $this->readStdout());
        $this->assertStringContainsString('vendor/bin/crest new asks for the flavor', $this->readStdout());
    }

    public function testTheWorkingFolderIsTheFolderWithoutTheDirectoryOption(): void
    {
        chdir($this->root);
        $this->answers("new\nmy-app\n");

        $this->assertSame(0, $this->runThroughKernel('guide', GuideCommand::class, [], true));
        $this->assertStringContainsString('Run this command in ' . $this->root . ':', $this->readStdout());
    }

    /**
     * @param list<string> $tokens
     */
    private function guide(string $answers, array $tokens = [], bool $interactive = true): int
    {
        $this->answers($answers);

        return $this->runThroughKernel(
            'guide',
            GuideCommand::class,
            ['--directory=' . $this->root, ...$tokens],
            $interactive
        );
    }

    /**
     * Runs guide with a reader of the tables in place of the database.
     *
     * @param Closure(Config): list<string> $tables
     */
    private function guideWithTables(string $answers, Closure $tables): int
    {
        $this->answers($answers);

        return $this->handleDirectly(
            new GuideCommand(new CommandLine(false), $tables),
            ['--directory=' . $this->root],
            true
        );
    }

    /**
     * The line of the command in stdout, without its four spaces.
     */
    private function resultLine(): string
    {
        if (1 !== preg_match('/^    (.+)$/m', $this->readStdout(), $match)) {
            $this->fail('stdout has no command line');
        }

        return rtrim($match[1]);
    }

    /**
     * The words that sh makes of the line.
     *
     * @return list<string>
     */
    private function shellTokens(string $line): array
    {
        $process = proc_open(['sh', '-c', "printf '%s\\n' " . $line], [1 => ['pipe', 'w']], $pipes);

        $this->assertTrue(is_resource($process));

        $printed = (string) stream_get_contents($pipes[1]);

        fclose($pipes[1]);
        proc_close($process);

        return explode("\n", rtrim($printed, "\n"));
    }
}
