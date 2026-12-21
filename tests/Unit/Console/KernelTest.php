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

namespace Crest\Tests\Unit\Console;

use Crest\Console\GlobalOptions;
use Crest\Console\Kernel;
use Crest\Console\Output;
use Crest\Console\PackageVersion;
use Crest\Console\Parsing\Definition;
use Crest\Console\Parsing\Option;
use Crest\Console\Registry;
use Crest\Tests\Support\CapturesOutput;
use Crest\Tests\Support\Console\AskingCommand;
use Crest\Tests\Support\Console\BadlyRuledCommand;
use Crest\Tests\Support\Console\FakeCommand;
use Crest\Tests\Support\Console\NotedCommand;
use Crest\Tests\Support\Console\RuledCommand;
use Crest\Tests\Support\Console\ThrowingCommand;
use PHPUnit\Framework\TestCase;

use function array_map;
use function preg_quote;
use function strpos;

use const PHP_EOL;

final class KernelTest extends TestCase
{
    use CapturesOutput;

    protected function setUp(): void
    {
        $this->captureStreams();
    }

    protected function tearDown(): void
    {
        $this->closeStreams();
    }

    /**
     * @return iterable<string, array{list<string>, string|null}>
     */
    public static function commandTokens(): iterable
    {
        yield 'no token' => [[], null];
        yield 'an option first' => [['--help'], null];
        yield 'the version' => [['-V'], null];
        yield 'the double dash' => [['--', 'x'], null];
        yield 'a command' => [['route:list', '--trace'], 'route:list'];
    }

    public function testABrokenRuleStopsTheCommand(): void
    {
        $status = $this->ruledKernel()->handle(['demo', 'ruled', '--a', '--b']);

        $this->assertSame(1, $status);
        $this->assertSame('demo: pass --a or --b, not both' . PHP_EOL, $this->readStderr());
        $this->assertSame('', $this->readStdout());
    }

    public function testACommandHasNoNotesByDefault(): void
    {
        $this->assertSame([], (new FakeCommand())->notes());
    }

    public function testACommandWithNoRulesHasNoRulesBlock(): void
    {
        $registry = (new Registry())->add('noted', NotedCommand::class);
        $kernel   = new Kernel('demo', $registry, 'phalcon/crest', new Output($this->stdout, $this->stderr, false));

        $kernel->handle(['demo', 'noted', '--help']);

        $this->assertStringNotContainsString('Rules:', $this->readStdout());
    }

    public function testACommandWithNotesAndNoRulesHasOneEmptyLineBeforeTheNotes(): void
    {
        $registry = (new Registry())->add('noted', NotedCommand::class);
        $kernel   = new Kernel('demo', $registry, 'phalcon/crest', new Output($this->stdout, $this->stderr, false));

        $kernel->handle(['demo', 'noted', '--help']);

        $stdout = $this->readStdout();

        $this->assertStringContainsString(PHP_EOL . PHP_EOL . 'Note one' . PHP_EOL . 'Note two' . PHP_EOL, $stdout);
        $this->assertStringNotContainsString(PHP_EOL . PHP_EOL . PHP_EOL . 'Note one', $stdout);
    }

    public function testAliasReachesTheOutput(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);
        $output->alias('/srv', '/home/u/app');

        $this->kernel($output)->handle(['demo', 'fake', '/srv/x']);

        $this->assertSame('hello /home/u/app/x' . PHP_EOL, $this->readStdout());
    }

    public function testAnEmptyLineSeparatesTheRulesFromTheNotes(): void
    {
        $this->ruledKernel()->handle(['demo', 'ruled', '--help']);

        $this->assertStringEndsWith(
            '  --a, --b: not both' . PHP_EOL . PHP_EOL . 'Note: the modes are a demo.' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testAnInteractiveRunAsksTheQuestion(): void
    {
        $this->answers("typed\n");

        $this->asking(['crest', 'ask']);

        $this->assertSame('answer: typed' . PHP_EOL, $this->readStdout());
        $this->assertSame('Name [default]: ', $this->readStderr());
    }

    public function testAnUnknownOptionWithNoCommandIsAnErrorOfTheDefault(): void
    {
        // With no command, all the tokens go to the default command. It does
        // not know the option, so the binding fails. The kernel's own listing
        // ignores options.
        $status = $this->defaultKernel()->handle(['demo', '--bogus']);

        $this->assertSame(1, $status);
        $this->assertSame("demo: unknown option '--bogus'" . PHP_EOL, $this->readStderr());
    }

    public function testARuleWithAnUndeclaredNameIsAProgrammingError(): void
    {
        $registry = (new Registry())->add('badly-ruled', BadlyRuledCommand::class);
        $kernel   = new Kernel('demo', $registry, 'phalcon/crest', new Output($this->stdout, $this->stderr, false));

        $status = $kernel->handle(['demo', 'badly-ruled']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            "a rule names the option '--x', which 'badly-ruled' does not declare",
            $this->readStderr()
        );
    }

    public function testBindingErrorIsAOneLineStderrMessage(): void
    {
        $status = $this->kernel()->handle(['demo', 'fake', 'a', 'b']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("demo: unexpected argument 'b'", $this->readStderr());
        $this->assertStringNotContainsString('#0', $this->readStderr());
    }

    /**
     * @dataProvider commandTokens
     *
     * @param list<string> $tokens
     */
    public function testCommandIsTheFirstTokenWhenItIsNotAnOption(array $tokens, ?string $expected): void
    {
        $this->assertSame($expected, Kernel::command($tokens));
    }

    public function testDoubleDashShieldsALaterHelpFlagFromTheKernel(): void
    {
        // `--` makes everything after it literal, so a positional of '--help'
        // must reach the command instead of printing usage.
        $status = $this->kernel()->handle(['demo', 'fake', '--', '--help']);

        $this->assertSame(0, $status);
        $this->assertSame('hello --help' . PHP_EOL, $this->readStdout());
    }

    public function testDoubleDashShieldsALaterTraceFlagFromTheKernel(): void
    {
        // Same rule for --trace: after `--` it is a value, so the failure below
        // must still render as a single line with no stack frames.
        $status = $this->kernel()->handle(['demo', 'fake', 'a', 'b', '--', '--trace']);

        $this->assertSame(1, $status);
        $this->assertStringNotContainsString('#0', $this->readStderr());
    }

    public function testGlobalOptionsAreAvailableToEveryCommand(): void
    {
        $status = $this->kernel()->handle(['demo', 'fake', '--directory', '/srv']);

        $this->assertSame(0, $status);
    }

    public function testGlobalsAreDeclaredOnceAndPubliclyReadable(): void
    {
        // Public because a tool embedding the kernel needs to document the
        // options it inherits without re-declaring them.
        $globals = GlobalOptions::globals();

        $this->assertSame('', $globals->getName());
        $this->assertNotNull($globals->findOption('config'));
        $this->assertNotNull($globals->findOption('directory'));
        $this->assertNotNull($globals->findOption('trace'));
        $this->assertSame('help', $globals->findOption('h')?->name);
        $this->assertSame('quiet', $globals->findOption('q')?->name);
        $this->assertSame('no-interaction', $globals->findOption('n')?->name);
    }

    public function testHelpForACommandRendersItsUsage(): void
    {
        $status = $this->kernel()->handle(['demo', 'fake', '--help']);

        $output = $this->readStdout();

        $this->assertSame(0, $status);
        $this->assertStringContainsString('A command that exists only for tests', $output);
        $this->assertStringContainsString('Usage: demo fake', $output);
        $this->assertStringContainsString('--directory', $output);
        $this->assertStringNotContainsString('hello', $output);
    }

    public function testHelpShowsTheAliasesOfACommandWithAnotherNameThanItsDefinition(): void
    {
        // A tool can register a class under a name that is not the name of
        // its definition: the help shows the aliases of the registered name.
        $registry = (new Registry())->add('other', FakeCommand::class, 'o');
        $kernel   = new Kernel('demo', $registry, 'phalcon/crest', new Output($this->stdout, $this->stderr, false));

        $kernel->handle(['demo', 'other', '--help']);

        $this->assertStringContainsString('Aliases: o' . PHP_EOL, $this->readStdout());
    }

    public function testHelpShowsTheAliasesOfTheCommand(): void
    {
        $this->aliasedKernel()->handle(['demo', 'fake', '--help']);

        $this->assertStringContainsString('Aliases: f, greet' . PHP_EOL, $this->readStdout());
    }

    public function testHelpShowsTheNotesOfTheCommand(): void
    {
        $registry = (new Registry())->add('noted', NotedCommand::class);
        $kernel   = new Kernel('demo', $registry, 'phalcon/crest', new Output($this->stdout, $this->stderr, false));

        $kernel->handle(['demo', 'noted', '--help']);

        $this->assertStringEndsWith('Note one' . PHP_EOL . 'Note two' . PHP_EOL, $this->readStdout());
    }

    public function testHelpThroughAnAliasOfACommandWithRulesAndNotesIsItsHelp(): void
    {
        $registry = (new Registry())->add('ruled', RuledCommand::class, 'r');

        (new Kernel('demo', $registry, 'phalcon/crest', new Output($this->stdout, $this->stderr, false)))
            ->handle(['demo', 'ruled', '--help']);

        $byName = $this->readStdout();

        $this->closeStreams();
        $this->captureStreams();

        (new Kernel('demo', $registry, 'phalcon/crest', new Output($this->stdout, $this->stderr, false)))
            ->handle(['demo', 'r', '--help']);

        $output = $this->readStdout();

        $this->assertSame($byName, $output);
        $this->assertStringContainsString('Aliases: r' . PHP_EOL, $output);
        $this->assertStringEndsWith(
            '  --a, --b: not both' . PHP_EOL . PHP_EOL . 'Note: the modes are a demo.' . PHP_EOL,
            $output
        );
    }

    public function testHelpThroughAnAliasShowsTheAliases(): void
    {
        // The kernel takes the name from the definition, not from the token:
        // `greet --help` shows the aliases of `fake`.
        $this->aliasedKernel()->handle(['demo', 'greet', '--help']);

        $output = $this->readStdout();

        $this->assertStringContainsString('Usage: demo fake', $output);
        $this->assertStringContainsString('Aliases: f, greet' . PHP_EOL, $output);
    }

    public function testKnownCommandRuns(): void
    {
        $status = $this->kernel()->handle(['demo', 'fake', 'phalcon']);

        $this->assertSame(0, $status);
        $this->assertSame('hello phalcon' . PHP_EOL, $this->readStdout());
    }

    public function testListCommandsIsSortedByName(): void
    {
        $registry = (new Registry())
            ->add('zebra', FakeCommand::class)
            ->add('alpha', ThrowingCommand::class);

        $kernel = new Kernel('demo', $registry, 'phalcon/crest', new Output($this->stdout, $this->stderr, false));

        $kernel->handle(['demo']);

        $output = $this->readStdout();

        $this->assertLessThan(strpos($output, 'zebra'), strpos($output, 'alpha'));
    }

    public function testListingIsBannerBlankLineThenTable(): void
    {
        $this->kernel()->handle(['demo']);

        // Asserted whole: the banner is concatenated and the blank line and
        // header row are each a separate call, so substring checks let a
        // dropped separator or a missing row through.
        $expected = Output::MARK . ' demo ' . PackageVersion::of('phalcon/crest') . PHP_EOL
            . PHP_EOL
            . 'COMMAND  DESCRIPTION' . PHP_EOL
            . 'fake     A command that exists only for tests' . PHP_EOL;

        $this->assertSame($expected, $this->readStdout());
    }

    public function testNoArgumentsListsCommands(): void
    {
        $status = $this->kernel()->handle(['demo']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString('fake', $this->readStdout());
    }

    public function testNoInteractionAsksNoQuestion(): void
    {
        $this->answers("typed\n");

        $this->asking(['crest', 'ask', '--no-interaction']);

        $this->assertSame('answer: default' . PHP_EOL, $this->readStdout());
    }

    public function testPathsAreTheGlobalsThatHoldHostPaths(): void
    {
        $this->assertSame(['config', 'directory'], $this->names(GlobalOptions::paths()));
        $this->assertSame(
            ['config', 'directory', 'trace', 'help', 'quiet', 'no-interaction'],
            $this->names(GlobalOptions::globals())
        );
    }

    public function testShortHelpFlagAlsoRendersUsage(): void
    {
        $status = $this->kernel()->handle(['demo', 'fake', '-h']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Usage: demo fake', $this->readStdout());
    }

    public function testShortVersionFlagMatchesTheLongOne(): void
    {
        $status = $this->kernel()->handle(['demo', '-V']);

        $this->assertSame(0, $status);
        $this->assertStringStartsWith(Output::MARK . ' demo ', $this->readStdout());
    }

    public function testTheCommandGetsTheSpellingOfTheList(): void
    {
        $status = $this->ruledKernel()->handle(['demo', 'ruled', '--mode=FAST']);

        $this->assertSame(0, $status);
        $this->assertSame('fast' . PHP_EOL, $this->readStdout());
    }

    public function testTheDefaultCommandGetsAllTheTokens(): void
    {
        $status = $this->defaultKernel()->handle(['demo', '--help']);

        $output = $this->readStdout();

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Usage: demo fake', $output);
        $this->assertStringNotContainsString('hello', $output);
    }

    public function testTheDefaultCommandGetsTheGlobalFlags(): void
    {
        // The default command asks a question. With -n it takes the default
        // answer; without -n it reads the typed one.
        $this->answers("typed\n");

        $this->asking(['tool', '-n'], true);

        $this->assertSame('answer: default' . PHP_EOL, $this->readStdout());
    }

    public function testTheHelpShowsAlsoWithTokensThatBreakARule(): void
    {
        $status = $this->ruledKernel()->handle(['demo', 'ruled', '--a', '--b', '--help']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString('Rules:', $this->readStdout());
    }

    public function testTheHelpShowsTheRules(): void
    {
        $this->ruledKernel()->handle(['demo', 'ruled', '--help']);

        $this->assertStringContainsString(
            'Rules:' . PHP_EOL
            . '  --mode: fast or slow' . PHP_EOL
            . '  --a, --b: not both' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testTheShortNoInteractionFlagAsksNoQuestion(): void
    {
        $this->answers("typed\n");

        $this->asking(['crest', 'ask', '-n']);

        $this->assertSame('answer: default' . PHP_EOL, $this->readStdout());
    }

    public function testTheVersionFlagAfterACommandIsAnUnknownOption(): void
    {
        // Only the first token can ask for the version.
        $status = $this->kernel()->handle(['demo', 'fake', '--version']);

        $this->assertSame(1, $status);
        $this->assertSame('', $this->readStdout());
        $this->assertSame("demo: unknown option '--version'" . PHP_EOL, $this->readStderr());
    }

    public function testTheVersionFlagsAreDeclaredOnce(): void
    {
        $this->assertSame(['--version', '-V'], GlobalOptions::VERSION);
    }

    public function testToolNameIsNeverHardcoded(): void
    {
        // The whole point of the constructor argument: nothing in the console
        // core may say "crest". If this fails, the extraction is broken.
        $this->kernel()->handle(['demo', 'nope']);
        $this->kernel()->handle(['demo', '--version']);

        $this->assertStringNotContainsStringIgnoringCase('crest', $this->readStdout());
        $this->assertStringNotContainsStringIgnoringCase('crest', $this->readStderr());
    }

    public function testTraceAddsStackFramesToABindingError(): void
    {
        $status = $this->kernel()->handle(['demo', 'fake', 'a', 'b', '--trace']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('#0', $this->readStderr());
    }

    public function testUnexpectedThrowableHonorsTrace(): void
    {
        $status = $this->throwingKernel()->handle(['demo', 'boom', '--trace']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('#0', $this->readStderr());
    }

    public function testUnexpectedThrowableIsAlsoOneCleanLine(): void
    {
        $status = $this->throwingKernel()->handle(['demo', 'boom']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('demo: the wheels came off', $this->readStderr());
        $this->assertStringNotContainsString('#0', $this->readStderr());
    }

    public function testUnknownCommandExitsOneWithStderr(): void
    {
        $status = $this->kernel()->handle(['demo', 'nope']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("demo: unknown command 'nope'", $this->readStderr());
    }

    public function testVersionIsHandledBeforeCommandResolution(): void
    {
        $status = $this->kernel()->handle(['demo', '--version']);

        $this->assertSame(0, $status);
        // Only the banner: no command runs after it.
        $this->assertMatchesRegularExpression(
            '/^' . preg_quote(Output::MARK, '/') . ' demo \S+' . preg_quote(PHP_EOL, '/') . '\z/',
            $this->readStdout()
        );
        $this->assertSame('', $this->readStderr());
    }

    public function testVersionLineCarriesAResolvedVersion(): void
    {
        $this->kernel()->handle(['demo', '--version']);

        // The mark, then 'demo ' plus something - an empty version would mean
        // the package lookup silently failed.
        $this->assertMatchesRegularExpression(
            '/^' . preg_quote(Output::MARK, '/') . ' demo \S+/',
            $this->readStdout()
        );
    }

    public function testWithADefaultNoCommandRunsTheDefault(): void
    {
        $status = $this->defaultKernel()->handle(['demo']);

        $this->assertSame(0, $status);
        $this->assertSame('hello world' . PHP_EOL, $this->readStdout());
    }

    private function aliasedKernel(): Kernel
    {
        $registry = (new Registry())->add('fake', FakeCommand::class, 'f', 'greet');

        return new Kernel('demo', $registry, 'phalcon/crest', new Output($this->stdout, $this->stderr, false));
    }

    /**
     * @param list<string> $argv
     * @param bool         $default True to make `ask` the default command
     */
    private function asking(array $argv, bool $default = false): void
    {
        $registry = (new Registry())->add('ask', AskingCommand::class);

        if (true === $default) {
            $registry->withDefault('ask');
        }

        $kernel = new Kernel(
            'tool',
            $registry,
            'vendor/package',
            new Output($this->stdout, $this->stderr, false, $this->stdin, true)
        );

        $kernel->handle($argv);
    }

    private function defaultKernel(): Kernel
    {
        $registry = (new Registry())
            ->add('fake', FakeCommand::class)
            ->withDefault('fake');

        return new Kernel('demo', $registry, 'phalcon/crest', new Output($this->stdout, $this->stderr, false));
    }

    private function kernel(?Output $output = null): Kernel
    {
        $registry = (new Registry())->add('fake', FakeCommand::class);

        $output ??= new Output($this->stdout, $this->stderr, false);

        return new Kernel('demo', $registry, 'phalcon/crest', $output);
    }

    /**
     * The option names of a definition, in the order of declaration.
     *
     * @return list<string>
     */
    private function names(Definition $definition): array
    {
        return array_map(static fn (Option $option): string => $option->name, $definition->getOptions());
    }

    private function ruledKernel(): Kernel
    {
        $registry = (new Registry())->add('ruled', RuledCommand::class);

        return new Kernel('demo', $registry, 'phalcon/crest', new Output($this->stdout, $this->stderr, false));
    }

    private function throwingKernel(): Kernel
    {
        $registry = (new Registry())->add('boom', ThrowingCommand::class);

        return new Kernel('demo', $registry, 'phalcon/crest', new Output($this->stdout, $this->stderr, false));
    }
}
