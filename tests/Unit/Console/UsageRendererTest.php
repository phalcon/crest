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

use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Console\Parsing\Option;
use Crest\Console\Parsing\OptionMode;
use Crest\Console\UsageRenderer;
use Crest\Tests\Support\CapturesOutput;
use PHPUnit\Framework\TestCase;

use const PHP_EOL;

/**
 * The help of a command: the usage block, and the parts of an option.
 */
final class UsageRendererTest extends TestCase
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
     * @return iterable<string, array{string, string}>
     */
    public static function valueMarkers(): iterable
    {
        yield 'no value' => ['force', '--force'];
        yield 'a value' => ['exclude=s', '--exclude=<value>'];
        yield 'an optional value' => ['output=s?', '--output[=<value>]'];
        yield 'a list' => ['fields=l', '--fields=<value,...>'];
    }

    public function testDescribeJoinsTheDefault(): void
    {
        $this->assertSame(
            'PHP version. Default: 8.4',
            UsageRenderer::describe(new Option('php', null, OptionMode::Required, '8.4', 'PHP version'))
        );
        $this->assertSame(
            'Default: 8.4',
            UsageRenderer::describe(new Option('php', null, OptionMode::Required, '8.4', ''))
        );
    }

    public function testDescribeJoinsTheDefaultOfANumber(): void
    {
        $this->assertSame(
            'Port. Default: 8080',
            UsageRenderer::describe(new Option('port', null, OptionMode::Required, 8080, 'Port'))
        );
        $this->assertSame(
            'Ratio. Default: 0.5',
            UsageRenderer::describe(new Option('ratio', null, OptionMode::Required, 0.5, 'Ratio'))
        );
    }

    public function testDescribeShowsNoDefaultForABooleanOrAList(): void
    {
        $this->assertSame(
            'Force',
            UsageRenderer::describe(new Option('force', null, OptionMode::None, false, 'Force'))
        );
        $this->assertSame(
            'Fields',
            UsageRenderer::describe(new Option('fields', null, OptionMode::List, [], 'Fields'))
        );
    }

    public function testDescribeWritesOneFullStopBeforeTheDefault(): void
    {
        $this->assertSame(
            'The PHP version. Default: 8.4',
            UsageRenderer::describe(new Option('php', null, OptionMode::Required, '8.4', 'The PHP version.'))
        );
    }

    public function testFlagHasNoShortName(): void
    {
        $this->assertSame(
            '--exclude=<value>',
            UsageRenderer::flag(new Option('exclude', 'x', OptionMode::Required, null, 'Tables'))
        );
    }

    public function testSynopsisIsTheUsageLineWithoutThePrefix(): void
    {
        $definition = Definition::for('make:action')
            ->argument('method', true)
            ->option('force');

        $this->assertSame('crest make:action <method> [options]', UsageRenderer::synopsis('crest', $definition));
    }

    public function testUsageAddsTheDefaultOfAnOption(): void
    {
        $definition = Definition::for('new')->option('php=s', 'PHP version', '8.4');

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))->usage('crest', $definition);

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

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))->usage('crest', $definition);

        $this->assertStringContainsString('Usage: crest make:action <method> [suffix]', $this->readStdout());
    }

    public function testUsageOmitsTheDescriptionBlockWhenThereIsNone(): void
    {
        $definition = Definition::for('bare');

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))->usage('crest', $definition);

        // With no description, no arguments and no options the whole block is
        // a single usage line - no leading blank, no section headings.
        $this->assertSame('Usage: crest bare' . PHP_EOL, $this->readStdout());
    }

    public function testUsageOmitsTheOptionsMarkerWhenNoneAreDeclared(): void
    {
        $definition = Definition::for('bare')->argument('only', true);

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))->usage('crest', $definition);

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

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))->usage('crest', $definition);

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

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))->usage('crest', $definition);

        $this->assertStringNotContainsString('Default:', $this->readStdout());
    }

    public function testUsageShowsTheAliasesAndTheNotesLast(): void
    {
        $definition = Definition::for('about');

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))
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

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))->usage('crest', $definition);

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

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))->usage('crest', $definition);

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

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))->usage('crest', $definition, [], ['Note']);

        $this->assertSame('Usage: crest about' . PHP_EOL . PHP_EOL . 'Note' . PHP_EOL, $this->readStdout());
    }

    public function testUsageShowsTheShortNameAfterTheMarker(): void
    {
        $definition = Definition::for('make:model')->option('exclude|x=s', 'Tables');

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))->usage('crest', $definition);

        $this->assertStringContainsString('  --exclude=<value>, -x  Tables' . PHP_EOL, $this->readStdout());
    }

    /**
     * @dataProvider valueMarkers
     */
    public function testUsageShowsTheValueMarkerOfEachMode(string $spec, string $marker): void
    {
        $definition = Definition::for('make:model')->option($spec, 'Text');

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))->usage('crest', $definition);

        $this->assertStringContainsString('  ' . $marker . '  Text' . PHP_EOL, $this->readStdout());
    }

    public function testUsageSkipsTheArgumentsSectionWhenThereAreNone(): void
    {
        $definition = Definition::for('about')->option('trace', 'Trace');

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))->usage('crest', $definition);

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

        (new UsageRenderer(new Output($this->stdout, $this->stderr, false)))->usage('crest', $definition, [], []);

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
}
