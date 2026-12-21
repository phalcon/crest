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

use Crest\Console\Exceptions\ChoicesWithoutValues;
use Crest\Console\Exceptions\UnknownChoice;
use Crest\Console\Parsing\Binder;
use Crest\Console\Parsing\Bound;
use Crest\Console\Parsing\Definition;
use Crest\Console\Rules\Choices;
use PHPUnit\Framework\TestCase;

final class ChoicesTest extends TestCase
{
    /**
     * @param list<string> $tokens
     */
    private static function bind(array $tokens): Bound
    {
        $definition = Definition::for('demo')
            ->argument('driver')
            ->option('responder=s', '', 'json');

        return (new Binder($definition))->bind($tokens);
    }

    private static function driver(): Choices
    {
        return Choices::argument('driver', ['mariadb', 'mysql', 'pgsql', 'sqlite']);
    }

    private static function responder(): Choices
    {
        return Choices::option('responder', ['json', 'view']);
    }

    public function testAnArgumentRuleNamesAnArgument(): void
    {
        $this->assertSame(['driver'], self::driver()->arguments());
        $this->assertSame([], self::driver()->options());
    }

    public function testAnArgumentValueBreaksTheRule(): void
    {
        $this->expectException(UnknownChoice::class);
        $this->expectExceptionMessage("unknown driver 'oracle'; expected mariadb, mysql, pgsql or sqlite");

        self::driver()->check(self::bind(['oracle']));
    }

    public function testAnEmptyArgumentValueBreaksTheRule(): void
    {
        $this->expectException(UnknownChoice::class);
        $this->expectExceptionMessage("unknown driver ''; expected mariadb, mysql, pgsql or sqlite");

        self::driver()->check(self::bind(['']));
    }

    public function testAnEmptyOptionValueBreaksTheRule(): void
    {
        // An empty value is not absent for a list: `--responder=` is not json.
        $this->expectException(UnknownChoice::class);
        $this->expectExceptionMessage("unknown responder ''; expected json or view");

        self::responder()->check(self::bind(['--responder=']));
    }

    public function testAnOptionRuleNamesAnOption(): void
    {
        $this->assertSame([], self::responder()->arguments());
        $this->assertSame(['responder'], self::responder()->options());
    }

    public function testAnotherValueBreaksTheRule(): void
    {
        $this->expectException(UnknownChoice::class);
        $this->expectExceptionMessage("unknown responder 'xml'; expected json or view");

        self::responder()->check(self::bind(['--responder=xml']));
    }

    public function testAValueInAnyCasePasses(): void
    {
        self::responder()->check(self::bind(['--responder=JSON']));
        self::driver()->check(self::bind(['MySQL']));

        $this->addToAssertionCount(1);
    }

    public function testAValueOfTheListPasses(): void
    {
        self::responder()->check(self::bind(['--responder=view']));

        $this->addToAssertionCount(1);
    }

    public function testAValueThatTheUserDidNotGiveIsNotChecked(): void
    {
        Choices::option('responder', ['view'])->check(self::bind([]));
        self::driver()->check(self::bind([]));

        $this->addToAssertionCount(1);
    }

    public function testNoValuesIsAProgrammingError(): void
    {
        $this->expectException(ChoicesWithoutValues::class);
        $this->expectExceptionMessage("a Choices rule needs values: 'responder'");

        Choices::option('responder', []);
    }

    public function testOneValueHasNoOr(): void
    {
        $this->assertSame('--a: x', Choices::option('a', ['x'])->line());
    }

    public function testSpellGivesTheSpellingOfTheList(): void
    {
        $this->assertSame('json', self::responder()->spell('Json'));
        $this->assertSame('mysql', self::driver()->spell('MYSQL'));
        $this->assertNull(self::responder()->spell('xml'));
    }

    public function testTheHelpLineOfAnArgument(): void
    {
        $this->assertSame('<driver>: mariadb, mysql, pgsql or sqlite', self::driver()->line());
    }

    public function testTheHelpLineOfAnOption(): void
    {
        $this->assertSame('--responder: json or view', self::responder()->line());
    }

    public function testTheNameAndTheValues(): void
    {
        $this->assertSame('responder', self::responder()->name());
        $this->assertSame(['json', 'view'], self::responder()->values());
    }
}
