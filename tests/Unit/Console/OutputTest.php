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

use Crest\Console\Exceptions\Exception;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Console\Parsing\Option;
use Crest\Console\Parsing\OptionMode;
use Crest\Tests\Support\CapturesOutput;
use PHPUnit\Framework\TestCase;

use function explode;
use function range;

use const PHP_EOL;

final class OutputTest extends TestCase
{
    use CapturesOutput;

    private const MENU = ['about' => 'Show the tool', 'make:model' => 'Create a model'];

    private const THREE = ['a' => 'The first', 'b' => 'The second', 'c' => 'The third'];

    protected function setUp(): void
    {
        $this->captureStreams();
    }

    protected function tearDown(): void
    {
        $this->closeStreams();
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function aliasBoundaries(): iterable
    {
        yield 'a file in the folder' => ['/srv/src/A.php', '/home/u/app/src/A.php'];
        yield 'the folder at the end' => ['root /srv', 'root /home/u/app'];
        yield 'the folder in quotes' => ["'/srv'", "'/home/u/app'"];
        yield 'two times' => ['/srv and /srv/a', '/home/u/app and /home/u/app/a'];
        yield 'a folder with the same start' => ['/srv-old/a', '/srv-old/a'];
        yield 'a longer name' => ['/srvx', '/srvx'];
        yield 'a name with a dot' => ['/srv.bak', '/srv.bak'];
        yield 'a deeper folder' => ['/x/srv/a', '/x/srv/a'];
        yield 'a non-ASCII folder before it' => ['/x/é/srv', '/x/é/srv'];
        yield 'a URL' => ['file:///srv/a', 'file:///srv/a'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function noAliasFolders(): iterable
    {
        yield 'empty' => [''];
        yield 'the root folder' => ['/'];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function valueMarkers(): iterable
    {
        yield 'no value' => ['force', '--force'];
        yield 'a value' => ['exclude=s', '--exclude=<value>'];
        yield 'an optional value' => ['output=s?', '--output[=<value>]'];
        yield 'a list' => ['fields=l', '--fields=<value,...>'];
    }

    public function testAliasChangesEachWrite(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);
        $output->alias('/srv', '/home/u/app');

        $output->line('a /srv/a');
        $output->success('b /srv/b');
        $output->write('c /srv/c');
        $output->error('d /srv/d');

        $this->assertSame(
            'a /home/u/app/a' . PHP_EOL . 'b /home/u/app/b' . PHP_EOL . 'c /home/u/app/c',
            $this->readStdout()
        );
        $this->assertSame('d /home/u/app/d' . PHP_EOL, $this->readStderr());
    }

    /**
     * @dataProvider aliasBoundaries
     */
    public function testAliasChangesOnlyTheWholeFolder(string $text, string $expected): void
    {
        $output = new Output($this->stdout, $this->stderr, false);
        $output->alias('/srv', '/home/u/app');

        $output->line($text);

        $this->assertSame($expected . PHP_EOL, $this->readStdout());
    }

    public function testAliasChangesThePrompt(): void
    {
        $this->answers("\n");
        $output = $this->interactive();
        $output->alias('/srv', '/home/u/app');

        $output->ask('Folder', '/srv/a');

        $this->assertSame('Folder [/home/u/app/a]: ', $this->readStderr());
    }

    public function testAliasKeepsTheTableColumnsInLine(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);
        $output->alias('/srv', '/home/u/app');

        $output->table(
            ['ITEM', 'VALUE', 'ORIGIN'],
            [['root', '/srv', 'crest.php'], ['flavor', 'adr', 'declared']]
        );

        $this->assertSame(
            'ITEM    VALUE        ORIGIN' . PHP_EOL
            . 'root    /home/u/app  crest.php' . PHP_EOL
            . 'flavor  adr          declared' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testAliasLeavesTextThatIsNotUtf8(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);
        $output->alias('/srv', '/home/u/app');

        $output->write("\xff /srv");

        $this->assertSame("\xff /srv", $this->readStdout());
    }

    public function testAliasQuotesTheFolder(): void
    {
        // The folder is text, not a pattern.
        $output = new Output($this->stdout, $this->stderr, false);
        $output->alias('/a+b', '/h');

        $output->line('/aab /a+b');

        $this->assertSame('/aab /h' . PHP_EOL, $this->readStdout());
    }

    public function testAliasReplacesOneTime(): void
    {
        // The host root contains the container root.
        $output = new Output($this->stdout, $this->stderr, false);
        $output->alias('/srv', '/srv/www/app');

        $output->line('/srv/a');
        $output->table(['A', 'B'], [['x', '/srv/b']]);

        $this->assertSame(
            '/srv/www/app/a' . PHP_EOL . 'A  B' . PHP_EOL . 'x  /srv/www/app/b' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testAskAgainAfterAnAnswerThatTheCheckRefuses(): void
    {
        $this->answers("bad\ngood\n");

        $answer = $this->interactive()->ask(
            'Name',
            'x',
            static fn (string $answer): ?string => 'bad' === $answer ? 'not that one' : null
        );

        $this->assertSame('good', $answer);
        $this->assertSame('', $this->readStdout());
        $this->assertSame('Name [x]: not that one' . PHP_EOL . 'Name [x]: ', $this->readStderr());
    }

    public function testAskReturnsTheAnswerWithoutTheLineEnd(): void
    {
        $this->answers("Shop\n");

        $this->assertSame('Shop', $this->interactive()->ask('Namespace', 'App'));
    }

    public function testAskReturnsTheDefaultForAnEmptyAnswer(): void
    {
        $this->answers("\n");

        $this->assertSame('App', $this->interactive()->ask('Namespace', 'App'));
    }

    public function testAskShowsNoBracketsForAnEmptyDefault(): void
    {
        $this->answers("\n");

        $this->assertSame('', $this->interactive()->ask('Front', ''));
        $this->assertSame('Front: ', $this->readStderr());
    }

    public function testAskStopsWhenTheInputEnds(): void
    {
        // Ctrl+D. Nothing is typed, so there is no answer. The error starts
        // on its own line.
        try {
            $this->interactive()->ask('Namespace', 'App');
            $this->fail('ask() did not stop');
        } catch (Exception $exception) {
            $this->assertSame('no answer; input ended', $exception->getMessage());
        }

        $this->assertSame('Namespace [App]: ' . PHP_EOL, $this->readStderr());
    }

    public function testAskWithoutInteractionReturnsTheDefaultAndWritesNothing(): void
    {
        $this->answers("Shop\n");

        $output = new Output($this->stdout, $this->stderr, false, $this->stdin, false);

        $this->assertSame('App', $output->ask('Namespace', 'App'));
        $this->assertSame('', $this->readStdout());
        $this->assertSame('', $this->readStderr());
    }

    public function testAskWithoutInteractionStopsWhenTheDefaultFailsTheCheck(): void
    {
        // Without interaction, crest cannot ask again.
        $output = new Output($this->stdout, $this->stderr, false, $this->stdin, false);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('bad default');

        $output->ask('Name', 'x', static fn (string $answer): string => 'bad default');
    }

    public function testAskWritesTheQuestionToStderr(): void
    {
        // A redirect of stdout keeps the prompt on the terminal, and out of
        // the file.
        $this->answers("Shop\n");

        $this->interactive()->ask('Namespace', 'App');

        $this->assertSame('', $this->readStdout());
        $this->assertSame('Namespace [App]: ', $this->readStderr());
    }

    public function testBannerColorsOnlyTheMarkWhenDecorated(): void
    {
        // The text after the mark is the caller's, and stays uncolored.
        $output = new Output($this->stdout, $this->stderr, true);

        $output->banner('demo 1.2.3');

        $this->assertSame(
            "\033[38;5;208m" . Output::MARK . "\033[0m" . ' demo 1.2.3' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testBannerPrintsTheMarkThenTheTextUndecorated(): void
    {
        // Undecorated keeps the glyph and drops the escapes: a piped run should
        // still read as a banner, just without color.
        $output = new Output($this->stdout, $this->stderr, false);

        $output->banner('demo 1.2.3');

        $this->assertSame(Output::MARK . ' demo 1.2.3' . PHP_EOL, $this->readStdout());
    }

    public function testChoiceAsksAgainForAnotherAnswer(): void
    {
        $this->answers("podman\ndocker\n");

        $this->assertSame('docker', $this->interactive()->choice('Runtime', ['host', 'docker'], 'host'));
        $this->assertSame(
            "Runtime (host, docker) [host]: 'podman' is not one of: host, docker" . PHP_EOL
            . 'Runtime (host, docker) [host]: ',
            $this->readStderr()
        );
    }

    public function testChoiceIgnoresTheCaseAndGivesTheSpellingOfTheList(): void
    {
        $this->answers("DOCKER\n");

        $this->assertSame('Docker', $this->interactive()->choice('Runtime', ['host', 'Docker'], 'host'));
    }

    public function testChoiceReturnsTheDefaultForAnEmptyAnswer(): void
    {
        $this->answers("\n");

        $this->assertSame('host', $this->interactive()->choice('Runtime', ['host', 'docker'], 'host'));
    }

    public function testDescribeJoinsTheDefault(): void
    {
        $this->assertSame(
            'PHP version. Default: 8.4',
            Output::describe(new Option('php', null, OptionMode::Required, '8.4', 'PHP version'))
        );
        $this->assertSame(
            'Default: 8.4',
            Output::describe(new Option('php', null, OptionMode::Required, '8.4', ''))
        );
    }

    public function testDescribeJoinsTheDefaultOfANumber(): void
    {
        $this->assertSame(
            'Port. Default: 8080',
            Output::describe(new Option('port', null, OptionMode::Required, 8080, 'Port'))
        );
        $this->assertSame(
            'Ratio. Default: 0.5',
            Output::describe(new Option('ratio', null, OptionMode::Required, 0.5, 'Ratio'))
        );
    }

    public function testDescribeShowsNoDefaultForABooleanOrAList(): void
    {
        $this->assertSame('Force', Output::describe(new Option('force', null, OptionMode::None, false, 'Force')));
        $this->assertSame('Fields', Output::describe(new Option('fields', null, OptionMode::List, [], 'Fields')));
    }

    public function testDescribeWritesOneFullStopBeforeTheDefault(): void
    {
        $this->assertSame(
            'The PHP version. Default: 8.4',
            Output::describe(new Option('php', null, OptionMode::Required, '8.4', 'The PHP version.'))
        );
    }

    public function testDisableInteractionStopsTheQuestions(): void
    {
        $this->answers("Shop\n");

        $output = $this->interactive();
        $output->disableInteraction();

        $this->assertSame('App', $output->ask('Namespace', 'App'));
        $this->assertSame('', $this->readStdout());
        $this->assertSame('', $this->readStderr());
    }

    public function testEachLineEndIsTheLineEndOfTheOs(): void
    {
        // A text can have either line end, for example a stub from a checkout
        // on Windows. The output has one kind: PHP_EOL.
        $output = new Output($this->stdout, $this->stderr, false);

        $output->line("a\nb\r\nc");
        $output->success("d\ne\r\nf");
        $output->write("g\nh\r\ni");
        $output->error("j\nk\r\nl");

        $this->assertSame(
            'a' . PHP_EOL . 'b' . PHP_EOL . 'c' . PHP_EOL
            . 'd' . PHP_EOL . 'e' . PHP_EOL . 'f' . PHP_EOL
            . 'g' . PHP_EOL . 'h' . PHP_EOL . 'i',
            $this->readStdout()
        );
        $this->assertSame('j' . PHP_EOL . 'k' . PHP_EOL . 'l' . PHP_EOL, $this->readStderr());
    }

    public function testErrorGoesToStderrNotStdout(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);

        $output->error('it broke');

        $this->assertSame('', $this->readStdout());
        $this->assertSame('it broke' . PHP_EOL, $this->readStderr());
    }

    public function testErrorWrapsInRedWhenDecorated(): void
    {
        $output = new Output($this->stdout, $this->stderr, true);

        $output->error('it broke');

        $this->assertSame("\033[31mit broke\033[0m" . PHP_EOL, $this->readStderr());
    }

    public function testFlagHasNoShortName(): void
    {
        $this->assertSame(
            '--exclude=<value>',
            Output::flag(new Option('exclude', 'x', OptionMode::Required, null, 'Tables'))
        );
    }

    public function testInteractionFollowsTheTerminalByDefault(): void
    {
        // php://memory is never a terminal: a pipe or CI asks no questions,
        // and nothing waits for input.
        $this->answers("Shop\n");

        $output = new Output($this->stdout, $this->stderr, false, $this->stdin);

        $this->assertSame('App', $output->ask('Namespace', 'App'));
        $this->assertSame('', $this->readStdout());
    }

    public function testIsInteractiveFollowsTheConstructorAndDisableInteraction(): void
    {
        $output = $this->interactive();

        $this->assertTrue($output->isInteractive());

        $output->disableInteraction();

        $this->assertFalse($output->isInteractive());
        $this->assertFalse((new Output($this->stdout, $this->stderr, false, $this->stdin, false))->isInteractive());
    }

    public function testLineWithNoArgumentWritesOnlyANewline(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);

        $output->line();

        $this->assertSame(PHP_EOL, $this->readStdout());
    }

    public function testLineWritesToStdoutWithNewline(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);

        $output->line('hello');

        $this->assertSame('hello' . PHP_EOL, $this->readStdout());
    }

    /**
     * @dataProvider noAliasFolders
     */
    public function testNoAliasForAnEmptyOrTheRootFolder(string $from): void
    {
        $output = new Output($this->stdout, $this->stderr, false);
        $output->alias($from, '/h');

        $output->line('/srv /');

        $this->assertSame('/srv /' . PHP_EOL, $this->readStdout());
    }

    public function testNoColorEnvironmentVariableDisablesDecoration(): void
    {
        putenv('NO_COLOR=1');

        try {
            // Auto-detect: NO_COLOR wins before the tty check is reached.
            $output = new Output($this->stdout, $this->stderr);

            $output->success('done');

            $this->assertSame('done' . PHP_EOL, $this->readStdout());
        } finally {
            putenv('NO_COLOR');
        }
    }

    public function testPickAsksAgainAfterAWrongAnswer(): void
    {
        $this->answers("1,,2\n4\nx\n2\n");

        $this->assertSame(['b'], $this->interactive()->pick('Change any options?', self::THREE));

        $stderr = $this->readStderr();

        $this->assertStringContainsString("'1,,2' is not a list of numbers from 1 to 3", $stderr);
        $this->assertStringContainsString("'4' is not a list of numbers from 1 to 3", $stderr);
        $this->assertStringContainsString("'x' is not a list of numbers from 1 to 3", $stderr);
    }

    public function testPickGivesNothingWhenTheRunIsNotInteractive(): void
    {
        $this->answers("1\n");

        $output = new Output($this->stdout, $this->stderr, false, $this->stdin, false);

        $this->assertSame([], $output->pick('Change any options?', self::THREE));
        $this->assertSame('', $this->readStdout());
        $this->assertSame('', $this->readStderr());
    }

    public function testPickTakesEachKeyOneTime(): void
    {
        $this->answers("2,2\n");

        $this->assertSame(['b'], $this->interactive()->pick('Change any options?', self::THREE));
    }

    public function testPickTakesNumbersSeparatedByCommas(): void
    {
        $this->answers(" 3, 1 \n");

        $this->assertSame(['a', 'c'], $this->interactive()->pick('Change any options?', self::THREE));
        $this->assertSame(
            '  [1] a  The first' . PHP_EOL . '  [2] b  The second' . PHP_EOL . '  [3] c  The third' . PHP_EOL
            . 'Change any options?: ',
            $this->readStderr()
        );
    }

    public function testPickWithAnEmptyAnswerGivesNothing(): void
    {
        $this->answers("\n");

        $this->assertSame([], $this->interactive()->pick('Change any options?', self::THREE));
    }

    public function testPickWithNoItemsAsksNothing(): void
    {
        $this->answers("1\n");

        $this->assertSame([], $this->interactive()->pick('Change any options?', []));
        $this->assertSame('', $this->readStderr());
    }

    public function testSelectAsksAgainAfterAWrongAnswer(): void
    {
        $this->answers("0\n3\nabc\n1\n");

        $this->assertSame('about', $this->interactive()->select('What do you want to do?', self::MENU));

        $stderr = $this->readStderr();

        $this->assertStringContainsString("'0' is not a number from 1 to 2, or a name of the list", $stderr);
        $this->assertStringContainsString("'3' is not a number from 1 to 2, or a name of the list", $stderr);
        $this->assertStringContainsString("'abc' is not a number from 1 to 2, or a name of the list", $stderr);
    }

    public function testSelectStopsWhenThereIsNothingToSelect(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('there is nothing to select');

        $this->interactive()->select('What do you want to do?', []);
    }

    public function testSelectStopsWhenTheRunIsNotInteractive(): void
    {
        $output = new Output($this->stdout, $this->stderr, false, $this->stdin, false);

        try {
            $output->select('What do you want to do?', self::MENU);
            $this->fail('select() gave an answer without a question');
        } catch (Exception $exception) {
            $this->assertSame("'' is not a number from 1 to 2, or a name of the list", $exception->getMessage());
        }

        $this->assertSame('', $this->readStderr());
    }

    public function testSelectTakesAName(): void
    {
        $this->answers("about\n");

        $this->assertSame('about', $this->interactive()->select('What do you want to do?', self::MENU));
    }

    public function testSelectTakesANumber(): void
    {
        $this->answers("2\n");

        $this->assertSame('make:model', $this->interactive()->select('What do you want to do?', self::MENU));
        $this->assertSame(
            '  [1] about       Show the tool' . PHP_EOL . '  [2] make:model  Create a model' . PHP_EOL
            . 'What do you want to do?: ',
            $this->readStderr()
        );
    }

    public function testSuccessIsUndecoratedWhenDecorationIsOff(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);

        $output->success('done');

        $this->assertSame('done' . PHP_EOL, $this->readStdout());
    }

    public function testSuccessWrapsInGreenWhenDecorated(): void
    {
        $output = new Output($this->stdout, $this->stderr, true);

        $output->success('done');

        $this->assertSame("\033[32mdone\033[0m" . PHP_EOL, $this->readStdout());
    }

    public function testSuggestChecksTheAnswer(): void
    {
        $this->answers("\n2\n");

        $value = $this->interactive()->suggest(
            'table',
            ['invoices', 'users'],
            '',
            static fn (string $answer): ?string => '' === $answer ? 'a value is required' : null
        );

        $this->assertSame('users', $value);
        $this->assertStringContainsString('a value is required', $this->readStderr());
    }

    public function testSuggestShowsANameOfDigits(): void
    {
        $this->answers("1\n");

        $this->assertSame('2024', $this->interactive()->suggest('table', ['2024', 'users'], ''));
        $this->assertStringStartsWith('  [1] 2024' . PHP_EOL . '  [2] users' . PHP_EOL, $this->readStderr());
    }

    public function testSuggestShowsNothingWhenTheRunIsNotInteractive(): void
    {
        $output = new Output($this->stdout, $this->stderr, false, $this->stdin, false);

        $this->assertSame('users', $output->suggest('table', ['invoices'], 'users'));
        $this->assertSame('', $this->readStderr());
    }

    public function testSuggestTakesANameOfDigitsBeforeANumber(): void
    {
        $this->answers("2\n");

        $this->assertSame('2', $this->interactive()->suggest('table', ['2', '5', 'users'], ''));
    }

    public function testSuggestTakesANumberOrAName(): void
    {
        $this->answers("2\nother\n\n3\n");

        $output = $this->interactive();

        $this->assertSame('users', $output->suggest('table', ['invoices', 'users'], 'x'));
        $this->assertSame('other', $output->suggest('table', ['invoices', 'users'], 'x'));
        $this->assertSame('x', $output->suggest('table', ['invoices', 'users'], 'x'));
        $this->assertSame('3', $output->suggest('table', ['invoices', 'users'], 'x'));
        $this->assertStringStartsWith(
            '  [1] invoices' . PHP_EOL . '  [2] users' . PHP_EOL . 'table [x]: ',
            $this->readStderr()
        );
    }

    public function testSynopsisIsTheUsageLineWithoutThePrefix(): void
    {
        $definition = Definition::for('make:action')
            ->argument('method', true)
            ->option('force');

        $this->assertSame('crest make:action <method> [options]', Output::synopsis('crest', $definition));
    }

    public function testTableGivesAnEntirelyEmptyColumnNoWidth(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);

        // Column 0 is empty in both the header and the row, so it must occupy
        // no characters at all - only the separator remains before 'x'.
        $output->table(['', '', ''], [['', 'x', 'y']], false);

        $this->assertSame('  x  y' . PHP_EOL, $this->readStdout());
    }

    public function testTableMeasuresMultibyteCellsByCharacterNotByte(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);

        // 'aeiou' and 'áéíóú' are both five characters; strlen would call the
        // second one ten bytes wide and over-pad the first column.
        $output->table(['H', 'V'], [['áéíóú', 'x'], ['aeiou', 'y']]);

        $expected = 'H      V' . PHP_EOL
            . 'áéíóú  x' . PHP_EOL
            . 'aeiou  y' . PHP_EOL;

        $this->assertSame($expected, $this->readStdout());
    }

    public function testTablePadsColumnsToTheWidestCell(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);

        $output->table(['NAME', 'VALUE'], [['php', '8.4.1'], ['label', 'dev']]);

        $expected = 'NAME   VALUE' . PHP_EOL
            . 'php    8.4.1' . PHP_EOL
            . 'label  dev' . PHP_EOL;

        $this->assertSame($expected, $this->readStdout());
    }

    public function testTableSuppressesTheHeaderRowButKeepsItsWidths(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);

        $output->table(['LONGHEADER', ''], [['a', 'b']], false);

        // The header row is not printed, but it still sizes the columns: 'a'
        // is padded out to the width of 'LONGHEADER'. That is what usage()
        // relies on to align two untitled columns.
        $this->assertSame('a           b' . PHP_EOL, $this->readStdout());
    }

    public function testTableTrimsTrailingPaddingFromTheLastColumn(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);

        $output->table(['A', 'B'], [['x', 'longer'], ['y', 'z']]);

        // 'z' must not be padded out to 'longer' width - the row is rtrimmed.
        $this->assertStringEndsWith('y  z' . PHP_EOL, $this->readStdout());
    }

    public function testTheNumbersArePaddedToTheWidestNumber(): void
    {
        $this->answers("10\n");

        $items = [];
        foreach (range(1, 10) as $number) {
            $items['k' . $number] = '';
        }

        $this->assertSame('k10', $this->interactive()->select('Pick', $items));

        $rows = explode(PHP_EOL, $this->readStderr());

        $this->assertSame('  [ 1] k1', $rows[0]);
        $this->assertSame('  [10] k10', $rows[9]);
    }

    public function testUndecoratedIsDetectedForANonTtyStream(): void
    {
        // php://memory is never a tty, so auto-detection must settle on
        // undecorated once NO_COLOR is out of the way.
        putenv('NO_COLOR');

        $output = new Output($this->stdout, $this->stderr);

        $output->success('done');

        $this->assertSame('done' . PHP_EOL, $this->readStdout());
    }

    public function testUsageAddsTheDefaultOfAnOption(): void
    {
        $definition = Definition::for('new')->option('php=s', 'PHP version', '8.4');

        (new Output($this->stdout, $this->stderr, false))->usage('crest', $definition);

        $this->assertStringContainsString(
            '  --php=<value>  PHP version. Default: 8.4' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testUsageBracketsRequiredAndOptionalArgumentsDifferently(): void
    {
        $definition = Definition::for('make:action')
            ->argument('method', true)
            ->argument('suffix', false);

        (new Output($this->stdout, $this->stderr, false))->usage('crest', $definition);

        $this->assertStringContainsString('Usage: crest make:action <method> [suffix]', $this->readStdout());
    }

    public function testUsageOmitsTheDescriptionBlockWhenThereIsNone(): void
    {
        $definition = Definition::for('bare');

        (new Output($this->stdout, $this->stderr, false))->usage('crest', $definition);

        // With no description, no arguments and no options the whole block is
        // a single usage line - no leading blank, no section headings.
        $this->assertSame('Usage: crest bare' . PHP_EOL, $this->readStdout());
    }

    public function testUsageOmitsTheOptionsMarkerWhenNoneAreDeclared(): void
    {
        $definition = Definition::for('bare')->argument('only', true);

        (new Output($this->stdout, $this->stderr, false))->usage('crest', $definition);

        $output = $this->readStdout();

        $this->assertStringContainsString('Usage: crest bare <only>', $output);
        $this->assertStringNotContainsString('[options]', $output);
        $this->assertStringNotContainsString('Options:', $output);
    }

    public function testUsageRendersDescriptionArgumentsAndOptions(): void
    {
        $definition = Definition::for('make:action', 'Create an action')
            ->argument('method', true, 'HTTP method')
            ->option('force|f', 'Overwrite');

        (new Output($this->stdout, $this->stderr, false))->usage('crest', $definition);

        $expected = 'Create an action' . PHP_EOL
            . PHP_EOL
            . 'Usage: crest make:action <method> [options]' . PHP_EOL
            . PHP_EOL
            . 'Arguments:' . PHP_EOL
            . '  method  HTTP method' . PHP_EOL
            . PHP_EOL
            . 'Options:' . PHP_EOL
            . '  --force, -f  Overwrite' . PHP_EOL;

        $this->assertSame($expected, $this->readStdout());
    }

    public function testUsageShowsNoDefaultForAFlagOrAnEmptyString(): void
    {
        $definition = Definition::for('make:module')
            ->option('force', 'Overwrite')
            ->option('name=s', 'Name', '');

        (new Output($this->stdout, $this->stderr, false))->usage('crest', $definition);

        $this->assertStringNotContainsString('Default:', $this->readStdout());
    }

    public function testUsageShowsTheAliasesAndTheNotesLast(): void
    {
        $definition = Definition::for('about');

        (new Output($this->stdout, $this->stderr, false))
            ->usage('crest', $definition, ['info', 'i'], ['Flavors: adr, mvc']);

        $expected = 'Usage: crest about' . PHP_EOL
            . PHP_EOL
            . 'Aliases: info, i' . PHP_EOL
            . 'Flavors: adr, mvc' . PHP_EOL;

        $this->assertSame($expected, $this->readStdout());
    }

    public function testUsageShowsTheExamplesWithTheToolName(): void
    {
        $definition = Definition::for('make:model')
            ->example('make:model users')
            ->example('make:model --all', 'all the tables')
            ->example('make:model users --force', 'overwrite');

        (new Output($this->stdout, $this->stderr, false))->usage('crest', $definition);

        $expected = 'Usage: crest make:model' . PHP_EOL
            . PHP_EOL
            . 'Examples:' . PHP_EOL
            . '  crest make:model users' . PHP_EOL
            . '  crest make:model --all          # all the tables' . PHP_EOL
            . '  crest make:model users --force  # overwrite' . PHP_EOL;

        $this->assertSame($expected, $this->readStdout());
    }

    public function testUsageShowsTheHelpTextAfterTheUsageLine(): void
    {
        $definition = Definition::for('make:model', 'Create a model')
            ->argument('table', false, 'Table name')
            ->help("One.\n\nTwo.");

        (new Output($this->stdout, $this->stderr, false))->usage('crest', $definition);

        $expected = 'Create a model' . PHP_EOL
            . PHP_EOL
            . 'Usage: crest make:model [table]' . PHP_EOL
            . PHP_EOL
            . 'One.' . PHP_EOL
            . PHP_EOL
            . 'Two.' . PHP_EOL
            . PHP_EOL
            . 'Arguments:' . PHP_EOL
            . '  table  Table name' . PHP_EOL;

        $this->assertSame($expected, $this->readStdout());
    }

    public function testUsageShowsTheNotesWithoutAliases(): void
    {
        $definition = Definition::for('about');

        (new Output($this->stdout, $this->stderr, false))->usage('crest', $definition, [], ['Note']);

        $this->assertSame('Usage: crest about' . PHP_EOL . PHP_EOL . 'Note' . PHP_EOL, $this->readStdout());
    }

    public function testUsageShowsTheShortNameAfterTheMarker(): void
    {
        $definition = Definition::for('make:model')->option('exclude|x=s', 'Tables');

        (new Output($this->stdout, $this->stderr, false))->usage('crest', $definition);

        $this->assertStringContainsString('  --exclude=<value>, -x  Tables' . PHP_EOL, $this->readStdout());
    }

    /**
     * @dataProvider valueMarkers
     */
    public function testUsageShowsTheValueMarkerOfEachMode(string $spec, string $marker): void
    {
        $definition = Definition::for('make:model')->option($spec, 'Text');

        (new Output($this->stdout, $this->stderr, false))->usage('crest', $definition);

        $this->assertStringContainsString('  ' . $marker . '  Text' . PHP_EOL, $this->readStdout());
    }

    public function testUsageSkipsTheArgumentsSectionWhenThereAreNone(): void
    {
        $definition = Definition::for('about')->option('trace', 'Trace');

        (new Output($this->stdout, $this->stderr, false))->usage('crest', $definition);

        $output = $this->readStdout();

        $this->assertStringNotContainsString('Arguments:', $output);
        $this->assertStringContainsString('Options:', $output);
        $this->assertStringContainsString('  --trace  Trace', $output);
    }

    public function testUsageWithoutTheNewPartsIsAsBefore(): void
    {
        // A command of a package that does not use the help text, the
        // examples, the aliases or the notes: no new block, no new empty line.
        $definition = Definition::for('make:action', 'Create an action')
            ->argument('method', true, 'HTTP method')
            ->option('force|f', 'Overwrite');

        (new Output($this->stdout, $this->stderr, false))->usage('crest', $definition, [], []);

        $expected = 'Create an action' . PHP_EOL
            . PHP_EOL
            . 'Usage: crest make:action <method> [options]' . PHP_EOL
            . PHP_EOL
            . 'Arguments:' . PHP_EOL
            . '  method  HTTP method' . PHP_EOL
            . PHP_EOL
            . 'Options:' . PHP_EOL
            . '  --force, -f  Overwrite' . PHP_EOL;

        $this->assertSame($expected, $this->readStdout());
    }

    public function testWriteEmitsNoTrailingNewline(): void
    {
        $output = new Output($this->stdout, $this->stderr, false);

        $output->write('partial');

        $this->assertSame('partial', $this->readStdout());
    }

    private function interactive(): Output
    {
        return new Output($this->stdout, $this->stderr, false, $this->stdin, true);
    }
}
