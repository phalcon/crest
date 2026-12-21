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

use Crest\Console\Exceptions\InvalidAnswer;
use Crest\Console\Exceptions\NoAnswer;
use Crest\Console\Exceptions\NothingToSelect;
use Crest\Console\Output;
use Crest\Console\Prompt;
use Crest\Tests\Support\CapturesOutput;
use PHPUnit\Framework\TestCase;

use function explode;
use function range;

use const PHP_EOL;

/**
 * The questions: one value, one of a list, some of a list, or a suggestion.
 */
final class PromptTest extends TestCase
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

    public function testAPromptMadeBeforeDisableInteractionAsksNothing(): void
    {
        $output = new Output($this->stdout, $this->stderr, false, $this->stdin, true);
        $prompt = new Prompt($output);

        $output->disableInteraction();

        $this->assertSame('d', $prompt->ask('Name', 'd'));
        $this->assertSame('', $this->readStderr());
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

        $prompt = new Prompt(new Output($this->stdout, $this->stderr, false, $this->stdin, false));

        $this->assertSame([], $prompt->pick('Change any options?', self::THREE));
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
        $this->expectException(NothingToSelect::class);
        $this->expectExceptionMessage('there is nothing to select');

        $this->interactive()->select('What do you want to do?', []);
    }

    public function testSelectStopsWhenTheRunIsNotInteractive(): void
    {
        $prompt = new Prompt(new Output($this->stdout, $this->stderr, false, $this->stdin, false));

        try {
            $prompt->select('What do you want to do?', self::MENU);
            $this->fail('select() gave an answer without a question');
        } catch (InvalidAnswer $exception) {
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

    public function testSelectWritesOneLineEndWhenTheInputEnds(): void
    {
        try {
            $this->interactive()->select('Pick', ['a' => 'A', 'b' => 'B']);
            $this->fail('select() gave an answer after the input ended');
        } catch (NoAnswer $exception) {
            $this->assertSame('no answer; input ended', $exception->getMessage());
        }

        $this->assertSame(
            '  [1] a  A' . PHP_EOL . '  [2] b  B' . PHP_EOL . 'Pick: ' . PHP_EOL,
            $this->readStderr()
        );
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
        $prompt = new Prompt(new Output($this->stdout, $this->stderr, false, $this->stdin, false));

        $this->assertSame('users', $prompt->suggest('table', ['invoices'], 'users'));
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

        $prompt = $this->interactive();

        $this->assertSame('users', $prompt->suggest('table', ['invoices', 'users'], 'x'));
        $this->assertSame('other', $prompt->suggest('table', ['invoices', 'users'], 'x'));
        $this->assertSame('x', $prompt->suggest('table', ['invoices', 'users'], 'x'));
        $this->assertSame('3', $prompt->suggest('table', ['invoices', 'users'], 'x'));
        $this->assertStringStartsWith(
            '  [1] invoices' . PHP_EOL . '  [2] users' . PHP_EOL . 'table [x]: ',
            $this->readStderr()
        );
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

    private function interactive(): Prompt
    {
        return new Prompt(new Output($this->stdout, $this->stderr, false, $this->stdin, true));
    }
}
