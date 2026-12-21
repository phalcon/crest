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

namespace Crest\Tests\Unit\Console\Rules;

use Crest\Console\Exceptions\ChoicesOnAFlag;
use Crest\Console\Exceptions\UndeclaredArgument;
use Crest\Console\Exceptions\UndeclaredOption;
use Crest\Console\Exceptions\UnknownChoice;
use Crest\Console\Parsing\Argument;
use Crest\Console\Parsing\Binder;
use Crest\Console\Parsing\Definition;
use Crest\Console\Parsing\Option;
use Crest\Console\Parsing\OptionMode;
use Crest\Console\Rules\Choices;
use Crest\Console\Rules\Excludes;
use Crest\Console\Rules\Needs;
use Crest\Console\Rules\Rules;
use PHPUnit\Framework\TestCase;

final class RulesTest extends TestCase
{
    private static function definition(): Definition
    {
        return Definition::for('demo')
            ->argument('driver')
            ->option('all')
            ->option('responder=s', '', 'json')
            ->option('stub=s');
    }

    private static function rules(): Rules
    {
        return new Rules(
            Choices::option('responder', ['json', 'view']),
            new Excludes('stub', 'responder'),
            Choices::argument('driver', ['mysql', 'sqlite'])
        );
    }

    public function testAnOptionNameThatIsAnArgumentIsAProgrammingError(): void
    {
        $this->expectException(UndeclaredOption::class);
        $this->expectExceptionMessage("a rule names the option '--driver', which 'demo' does not declare");

        (new Rules(new Needs('driver', 'all')))->verify(self::definition());
    }

    public function testAnUndeclaredArgumentIsAProgrammingError(): void
    {
        $this->expectException(UndeclaredArgument::class);
        $this->expectExceptionMessage("a rule names the argument '<table>', which 'demo' does not declare");

        (new Rules(Choices::argument('table', ['users'])))->verify(self::definition());
    }

    public function testAnUndeclaredOptionIsAProgrammingError(): void
    {
        $this->expectException(UndeclaredOption::class);
        $this->expectExceptionMessage("a rule names the option '--x', which 'demo' does not declare");

        (new Rules(new Needs('x', 'all')))->apply(self::definition(), (new Binder(self::definition()))->bind([]));
    }

    public function testApplyGivesTheSpellingOfTheList(): void
    {
        $definition = self::definition();
        $bound      = self::rules()
            ->apply($definition, (new Binder($definition))->bind(['MySQL', '--responder=JSON', '--all']));

        $this->assertSame('mysql', $bound->argument('driver'));
        $this->assertSame('json', $bound->option('responder'));
        $this->assertTrue($bound->option('all'));
        $this->assertTrue($bound->hasOption('responder'));
        $this->assertTrue($bound->hasOption('all'));
        $this->assertFalse($bound->hasOption('stub'));
        $this->assertNull($bound->option('stub'));
    }

    public function testApplyKeepsAValueThatTheUserDidNotGive(): void
    {
        $definition = self::definition();
        $bound      = self::rules()->apply($definition, (new Binder($definition))->bind([]));

        $this->assertNull($bound->argument('driver'));
        $this->assertSame('json', $bound->option('responder'));
        $this->assertFalse($bound->hasOption('responder'));

        $bound = (new Rules(Choices::option('responder', ['view'])))
            ->apply($definition, (new Binder($definition))->bind([]));

        $this->assertSame('json', $bound->option('responder'));
    }

    public function testChoicesGivesTheValuesOfAName(): void
    {
        $responder = new Option('responder', null, OptionMode::Required, 'json', '');
        $stub      = new Option('stub', null, OptionMode::Required, null, '');

        $this->assertSame(['json', 'view'], self::rules()->choices($responder));
        $this->assertSame(['mysql', 'sqlite'], self::rules()->choices(new Argument('driver', true, null, '')));
        $this->assertNull(self::rules()->choices($stub));
    }

    public function testChoicesOnAFlagIsAProgrammingError(): void
    {
        $this->expectException(ChoicesOnAFlag::class);
        $this->expectExceptionMessage("a Choices rule needs an option with a value: '--all'");

        (new Rules(Choices::option('all', ['yes'])))->verify(self::definition());
    }

    public function testNoRulesGiveNoLines(): void
    {
        $this->assertSame([], (new Rules())->lines());
        $this->assertSame([], (new Rules())->descriptions());
    }

    public function testRulesGivenByNameGiveAList(): void
    {
        $rules = new Rules(...['first' => new Needs('stub', 'all')]);

        $this->assertSame(['--stub: only with --all'], $rules->descriptions());
    }

    public function testTheChoicesOfAnArgumentAreNotTheChoicesOfAnOptionWithItsName(): void
    {
        $rules = new Rules(Choices::argument('flavor', ['mvc', 'adr']));

        $this->assertNull($rules->choices(new Option('flavor', null, OptionMode::Required, null, '')));
        $this->assertSame(['mvc', 'adr'], $rules->choices(new Argument('flavor', false, null, '')));
    }

    public function testTheChoicesOfAnOptionAreNotTheChoicesOfAnArgumentWithItsName(): void
    {
        $rules = new Rules(Choices::option('flavor', ['mvc', 'adr']));

        $this->assertNull($rules->choices(new Argument('flavor', false, null, '')));
        $this->assertSame(['mvc', 'adr'], $rules->choices(new Option('flavor', null, OptionMode::Required, null, '')));
    }

    public function testTheDescriptionsAreTheLinesOfTheRules(): void
    {
        $this->assertSame(
            [
                '--responder: json or view',
                '--stub, --responder: not both',
                '<driver>: mysql or sqlite',
            ],
            self::rules()->descriptions()
        );
    }

    public function testTheFirstBrokenRuleWins(): void
    {
        $definition = self::definition();

        $this->expectException(UnknownChoice::class);
        $this->expectExceptionMessage("unknown responder 'xml'; expected json or view");

        self::rules()->apply($definition, (new Binder($definition))->bind(['oracle', '--stub=x', '--responder=xml']));
    }

    public function testTheLinesHaveAHeading(): void
    {
        $this->assertSame(
            [
                'Rules:',
                '  --responder: json or view',
                '  --stub, --responder: not both',
                '  <driver>: mysql or sqlite',
            ],
            self::rules()->lines()
        );
    }

    public function testVerifyPassesForDeclaredNames(): void
    {
        self::rules()->verify(self::definition());

        $this->addToAssertionCount(1);
    }
}
