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

use Crest\Console\Exceptions\ExclusiveOptions;
use Crest\Console\Interview;
use Crest\Console\Output;
use Crest\Console\Parsing\Binder;
use Crest\Console\Parsing\Definition;
use Crest\Console\Rules\Choices;
use Crest\Console\Rules\Excludes;
use Crest\Console\Rules\Rules;
use Crest\Tests\Support\CapturesOutput;
use PHPUnit\Framework\TestCase;

use const PHP_EOL;

final class InterviewTest extends TestCase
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

    private static function excluding(): Rules
    {
        return new Rules(Choices::option('responder', ['json', 'view']), new Excludes('stub', 'responder'));
    }

    public function testABareOptionalOptionBeforeAnArgumentGetsTheSeparator(): void
    {
        $definition = Definition::for('demo', 'Demo')
            ->argument('method', true)
            ->option('output=s?', '', 'out.txt');

        $tokens = $this->interview($definition, "GET\n1\n\n");
        $bound  = (new Binder($definition))->bind($tokens);

        $this->assertSame(['--output', '--', 'GET'], $tokens);
        $this->assertSame('GET', $bound->argument('method'));
        $this->assertSame('out.txt', $bound->option('output'));
    }

    public function testABareOptionalOptionBindsToItsDefault(): void
    {
        $definition = Definition::for('demo', 'Demo')->option('output=s?', '', 'out.txt');

        $tokens = $this->interview($definition, "1\n\n");

        $this->assertSame(['--output'], $tokens);
        $this->assertSame('out.txt', (new Binder($definition))->bind($tokens)->option('output'));
    }

    public function testABrokenRuleAsksTheOptionsAgain(): void
    {
        $definition = Definition::for('demo', 'Demo')
            ->argument('method', true)
            ->option('responder=s', '', 'json')
            ->option('stub=s');

        $tokens = $this->interview($definition, "GET\n1,2\nview\ncustom\n2\ncustom\n", self::excluding());

        $this->assertSame(['--stub=custom', 'GET'], $tokens);
        $this->assertStringContainsString('pass --stub or --responder, not both' . PHP_EOL, $this->readStderr());
    }

    public function testADefinitionWithNothingAsksNothing(): void
    {
        $this->assertSame([], $this->interview(Definition::for('demo', 'Demo'), ''));
        $this->assertSame('', $this->readStderr());
    }

    public function testAFlag(): void
    {
        $this->assertSame(['--force'], $this->interview(Definition::for('demo', 'Demo')->option('force'), "1\n"));
    }

    public function testAListOptionTrimsTheValues(): void
    {
        $definition = Definition::for('demo', 'Demo')->option('fields=l');

        $this->assertSame(['--fields=a,b'], $this->interview($definition, "1\n a , b \n"));
        $this->assertStringContainsString('--fields (values separated by commas): ', $this->readStderr());
    }

    public function testAnArgumentThatStartsWithADashComesAfterTheSeparator(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('path', true)->option('force');

        $this->assertSame(['--', '-x'], $this->interview($definition, "-x\n\n"));
    }

    public function testAnArgumentWithSuggestionsShowsThem(): void
    {
        $definition = Definition::for('demo', 'Demo')
            ->argument('table', true, 'Table name')
            ->argument('other', true);
        $asked      = [];

        $this->answers("2\nvalue\n");

        $tokens = (new Interview(new Output($this->stdout, $this->stderr, false, $this->stdin, true)))->ask(
            $definition,
            new Rules(),
            static function (string $name) use (&$asked): ?array {
                $asked[] = $name;

                return 'table' === $name ? ['invoices', 'users'] : null;
            }
        );

        $this->assertSame(['users', 'value'], $tokens);
        $this->assertSame(['table', 'other'], $asked);
        $this->assertStringStartsWith(
            '  [1] invoices' . PHP_EOL . '  [2] users' . PHP_EOL . 'table (Table name): ',
            $this->readStderr()
        );
    }

    public function testAnEmptyListIsAskedAgain(): void
    {
        $definition = Definition::for('demo', 'Demo')->option('fields=l');

        $this->assertSame(['--fields=x'], $this->interview($definition, "1\n , \nx\n"));
        $this->assertStringContainsString('a value is required', $this->readStderr());
    }

    public function testAnEmptyOptionalArgumentEndsTheArguments(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('a', false, '', 'x')->argument('b');

        $this->assertSame([], $this->interview($definition, "\n"));
        $this->assertSame('a [x]: ', $this->readStderr());
    }

    public function testAnOptionalArgumentWithAValue(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('a')->argument('b');

        $this->assertSame(['y'], $this->interview($definition, "y\n\n"));
    }

    public function testAnOptionalArgumentWithChoicesAndNoDefaultCanStayEmpty(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('mode', false, 'The mode');

        $this->answers("x\n\n");

        $tokens = (new Interview(new Output($this->stdout, $this->stderr, false, $this->stdin, true)))
            ->ask($definition, new Rules(Choices::argument('mode', ['fast', 'slow'])));

        $this->assertSame([], $tokens);
        $this->assertStringContainsString('mode (The mode) (fast, slow; Enter for no value): ', $this->readStderr());
        $this->assertStringContainsString("'x' is not one of: fast, slow", $this->readStderr());
    }

    public function testAnOptionalArgumentWithChoicesAndNoDefaultTakesAChoice(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('mode', false);

        $this->answers("SLOW\n");

        $tokens = (new Interview(new Output($this->stdout, $this->stderr, false, $this->stdin, true)))
            ->ask($definition, new Rules(Choices::argument('mode', ['fast', 'slow'])));

        $this->assertSame(['slow'], $tokens);
    }

    public function testAnOptionalArgumentWithChoicesAsksForOneOfThem(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('driver', false, '', 'mysql');
        $rules      = new Rules(Choices::argument('driver', ['mysql', 'sqlite']));

        $this->assertSame(['sqlite'], $this->interview($definition, "oracle\nSQLITE\n", $rules));
        $this->assertStringContainsString("'oracle' is not one of: mysql, sqlite", $this->readStderr());
    }

    public function testAnOptionalArgumentWithChoicesEndsWithItsDefault(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('driver', false, '', 'mysql');
        $rules      = new Rules(Choices::argument('driver', ['mysql', 'sqlite']));

        $this->assertSame([], $this->interview($definition, "\n", $rules));
        $this->assertStringContainsString('driver (mysql, sqlite) [mysql]: ', $this->readStderr());
    }

    public function testAnOptionalArgumentWithChoicesIgnoresTheCaseOfTheList(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('mode', false);

        $this->answers("slow\n");

        $tokens = (new Interview(new Output($this->stdout, $this->stderr, false, $this->stdin, true)))
            ->ask($definition, new Rules(Choices::argument('mode', ['Fast', 'Slow'])));

        $this->assertSame(['Slow'], $tokens);
    }

    public function testAnOptionalArgumentWithSuggestionsEndsWithItsDefault(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('table', false, '', 'users');

        $this->answers("\n");

        $tokens = (new Interview(new Output($this->stdout, $this->stderr, false, $this->stdin, true)))->ask(
            $definition,
            new Rules(),
            static fn (string $name): array => ['invoices', 'users']
        );

        $this->assertSame([], $tokens);
        $this->assertStringContainsString('table [users]: ', $this->readStderr());
    }

    public function testAnOptionalOptionWithAValue(): void
    {
        $definition = Definition::for('demo', 'Demo')->option('output=s?');

        $this->assertSame(['--output=x'], $this->interview($definition, "1\nx\n"));
        $this->assertStringContainsString('--output (Enter for no value): ', $this->readStderr());
    }

    public function testAnOptionalOptionWithNoValue(): void
    {
        $definition = Definition::for('demo', 'Demo')->option('output=s?');

        $this->assertSame(['--output'], $this->interview($definition, "1\n\n"));
    }

    public function testAnOptionWithChoicesAsksForOneOfThem(): void
    {
        $definition = Definition::for('demo', 'Demo')->option('responder=s', '', 'json');
        $rules      = new Rules(Choices::option('responder', ['json', 'view']));

        $this->assertSame(['--responder=view'], $this->interview($definition, "1\nxml\nVIEW\n", $rules));

        $stderr = $this->readStderr();

        $this->assertStringContainsString('--responder (json, view) [json]: ', $stderr);
        $this->assertStringContainsString("'xml' is not one of: json, view", $stderr);
    }

    public function testARequiredArgumentIsAskedUntilItHasAValue(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('method', true, 'HTTP method');

        $this->assertSame(['GET'], $this->interview($definition, "\nGET\n"));

        $stderr = $this->readStderr();

        $this->assertStringContainsString('method (HTTP method): ', $stderr);
        $this->assertStringContainsString('a value is required', $stderr);
    }

    public function testARequiredArgumentWithChoicesAsksForOneOfThem(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('driver', true, 'The database');
        $rules      = new Rules(Choices::argument('driver', ['mysql', 'sqlite']));

        $this->assertSame(['sqlite'], $this->interview($definition, "\nSQLite\n", $rules));

        $stderr = $this->readStderr();

        $this->assertStringContainsString('driver (The database) (mysql, sqlite): ', $stderr);
        $this->assertStringContainsString("'' is not one of: mysql, sqlite", $stderr);
    }

    public function testARequiredOptionIsAskedUntilItHasAValue(): void
    {
        $definition = Definition::for('demo', 'Demo')->option('name=s');

        $this->assertSame(['--name=x'], $this->interview($definition, "1\n\nx\n"));
        $this->assertStringContainsString('a value is required', $this->readStderr());
    }

    public function testARequiredOptionTakesItsDefaultOnEnter(): void
    {
        $definition = Definition::for('demo', 'Demo')->option('responder=s', '', 'json');

        $this->assertSame(['--responder=json'], $this->interview($definition, "1\n\n"));
        $this->assertStringContainsString('--responder [json]: ', $this->readStderr());
    }

    public function testARequiredOptionWithAFloatDefault(): void
    {
        $definition = Definition::for('demo', 'Demo')->option('ratio=s', '', 1.5);

        $this->assertSame(['--ratio=1.5'], $this->interview($definition, "1\n\n"));
        $this->assertStringContainsString('--ratio [1.5]: ', $this->readStderr());
    }

    public function testARequiredOptionWithAnIntDefault(): void
    {
        $definition = Definition::for('demo', 'Demo')->option('port=s', '', 8080);

        $this->assertSame(['--port=8080'], $this->interview($definition, "1\n\n"));
    }

    public function testNoPickedOptionGivesOnlyTheArguments(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('path', true)->option('force');

        $this->assertSame(['/x'], $this->interview($definition, "/x\n\n"));
    }

    public function testTheLoopStopsWhenTheOptionsDoNotChange(): void
    {
        $definition = Definition::for('demo', 'Demo')
            ->option('responder=s', '', 'json')
            ->option('stub=s');

        $this->expectException(ExclusiveOptions::class);
        $this->expectExceptionMessage('pass --stub or --responder, not both');

        $this->interview($definition, "1,2\nview\ncustom\n1,2\nview\ncustom\n", self::excluding());
    }

    public function testTheOptionListShowsTheFlagsAndTheDescriptions(): void
    {
        $definition = Definition::for('demo', 'Demo')->option('fields=l', 'The fields')->option('force');

        $this->interview($definition, "\n");

        $stderr = $this->readStderr();

        $this->assertStringContainsString('  [1] --fields=<value,...>  The fields', $stderr);
        $this->assertStringContainsString('  [2] --force', $stderr);
        $this->assertStringContainsString('Change any options?: ', $stderr);
    }

    public function testTheOptionsComeBeforeTheArguments(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('path', true)->option('force');

        $this->assertSame(['--force', '/x'], $this->interview($definition, "/x\n1\n"));
    }

    public function testTheSeparatorKeepsThePickedOptionsAndEachArgument(): void
    {
        $definition = Definition::for('demo', 'Demo')
            ->argument('method', true)
            ->argument('path', true)
            ->option('force');

        $tokens = $this->interview($definition, "GET\n-x\n1\n");

        $this->assertSame(['--force', '--', 'GET', '-x'], $tokens);
        $this->assertSame('-x', (new Binder($definition))->bind($tokens)->argument('path'));
    }

    public function testTheTokensBindToTheAnswers(): void
    {
        $definition = Definition::for('demo', 'Demo')
            ->argument('method', true)
            ->argument('path')
            ->option('force')
            ->option('responder=s')
            ->option('output=s?')
            ->option('fields=l');

        $bound = (new Binder($definition))->bind($this->interview($definition, "GET\n/x\n1,2,3,4\njson\nfile\na,b\n"));

        $this->assertSame('GET', $bound->argument('method'));
        $this->assertSame('/x', $bound->argument('path'));
        $this->assertTrue($bound->option('force'));
        $this->assertSame('json', $bound->option('responder'));
        $this->assertSame('file', $bound->option('output'));
        $this->assertSame(['a', 'b'], $bound->option('fields'));
    }

    /**
     * @return list<string>
     */
    private function interview(Definition $definition, string $answers, ?Rules $rules = null): array
    {
        $this->answers($answers);

        return (new Interview(new Output($this->stdout, $this->stderr, false, $this->stdin, true)))
            ->ask($definition, $rules ?? new Rules());
    }
}
