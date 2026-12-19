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

use Crest\Console\Interview;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Tests\Support\CapturesOutput;
use PHPUnit\Framework\TestCase;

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

    public function testABareOptionalOptionBeforeAnArgumentGetsTheSeparator(): void
    {
        $definition = Definition::for('demo', 'Demo')
            ->argument('method', true)
            ->option('output=s?', '', 'out.txt');

        $tokens = $this->interview($definition, "GET\n1\n\n");
        $bound  = $definition->bind($tokens);

        $this->assertSame(['--output', '--', 'GET'], $tokens);
        $this->assertSame('GET', $bound->argument('method'));
        $this->assertSame('out.txt', $bound->option('output'));
    }

    public function testABareOptionalOptionBindsToItsDefault(): void
    {
        $definition = Definition::for('demo', 'Demo')->option('output=s?', '', 'out.txt');

        $tokens = $this->interview($definition, "1\n\n");

        $this->assertSame(['--output'], $tokens);
        $this->assertSame('out.txt', $definition->bind($tokens)->option('output'));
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

    public function testARequiredArgumentIsAskedUntilItHasAValue(): void
    {
        $definition = Definition::for('demo', 'Demo')->argument('method', true, 'HTTP method');

        $this->assertSame(['GET'], $this->interview($definition, "\nGET\n"));

        $stderr = $this->readStderr();

        $this->assertStringContainsString('method (HTTP method): ', $stderr);
        $this->assertStringContainsString('a value is required', $stderr);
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
        $this->assertSame('-x', $definition->bind($tokens)->argument('path'));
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

        $bound = $definition->bind($this->interview($definition, "GET\n/x\n1,2,3,4\njson\nfile\na,b\n"));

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
    private function interview(Definition $definition, string $answers): array
    {
        $this->answers($answers);

        return (new Interview(new Output($this->stdout, $this->stderr, false, $this->stdin, true)))->ask($definition);
    }
}
