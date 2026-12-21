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

namespace Crest\Tests\Unit\Command\Guide;

use Crest\Commands;
use Crest\Console\Command\Command;
use Crest\Console\Interview;
use Crest\Console\Output;
use Crest\Console\Parsing\Binder;
use Crest\Console\Parsing\OptionMode;
use Crest\Console\Rules\Rules;
use Crest\Tests\Support\CapturesOutput;
use PHPUnit\Framework\TestCase;

use function count;
use function implode;
use function range;

/**
 * The questions of `crest guide` for each command of crest give tokens that
 * the command reads back as the answers. A new argument, option or rule of a
 * command is in these tests with no change to them.
 */
final class RoundTripTest extends TestCase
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
     * @return iterable<string, array{class-string<Command>}>
     */
    public static function ownCommands(): iterable
    {
        foreach (Commands::own()->all() as $name => $class) {
            yield $name => [$class];
        }
    }

    /**
     * The first value of each list, a text for each other argument, and no
     * option: the tokens pass the rules of the command.
     *
     * @dataProvider ownCommands
     *
     * @param class-string<Command> $class
     */
    public function testTheMinimalAnswersOfEachOwnCommandPassItsRules(string $class): void
    {
        $command    = new $class();
        $definition = $command->define();
        $rules      = $command->rules();
        $answers    = '';

        foreach ($definition->getArguments() as $argument) {
            $answers .= ($rules->choices($argument)[0] ?? 'value-' . $argument->name) . "\n";
        }

        $this->answers($answers . "\n");

        $tokens = (new Interview(new Output($this->stdout, $this->stderr, false, $this->stdin, true)))
            ->ask($definition, $rules);

        $rules->apply($definition, (new Binder($definition))->bind($tokens));

        $this->addToAssertionCount(1);
    }

    /**
     * @dataProvider ownCommands
     *
     * @param class-string<Command> $class
     */
    public function testTheTokensOfEachOwnCommandBindToTheAnswers(string $class): void
    {
        $definition = (new $class())->define();
        $answers    = '';

        foreach ($definition->getArguments() as $argument) {
            $answers .= 'value-' . $argument->name . "\n";
        }

        $options = $definition->getOptions();
        if ([] !== $options) {
            $answers .= implode(',', range(1, count($options))) . "\n";
            foreach ($options as $option) {
                $answers .= match ($option->mode) {
                    OptionMode::None     => '',
                    OptionMode::List     => "a,b\n",
                    OptionMode::Optional,
                    OptionMode::Required => "v\n",
                };
            }
        }

        $this->answers($answers);

        $tokens = (new Interview(new Output($this->stdout, $this->stderr, false, $this->stdin, true)))
            ->ask($definition, new Rules());
        $bound  = (new Binder($definition))->bind($tokens);

        $this->assertCount(count($definition->getArguments()) + count($options), $tokens);

        foreach ($definition->getArguments() as $argument) {
            $this->assertSame('value-' . $argument->name, $bound->argument($argument->name), $argument->name);
        }

        foreach ($options as $option) {
            $this->assertSame(
                match ($option->mode) {
                    OptionMode::None     => true,
                    OptionMode::List     => ['a', 'b'],
                    OptionMode::Optional,
                    OptionMode::Required => 'v',
                },
                $bound->option($option->name),
                $option->name
            );
        }
    }
}
