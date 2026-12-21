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

use Crest\Console\Exceptions\ArgumentAndOptionGiven;
use Crest\Console\Exceptions\ArgumentOrOptionMissing;
use Crest\Console\Parsing\Binder;
use Crest\Console\Parsing\Bound;
use Crest\Console\Parsing\Definition;
use Crest\Console\Rules\OneOf;
use PHPUnit\Framework\TestCase;

final class OneOfTest extends TestCase
{
    /**
     * @param list<string> $tokens
     */
    private static function bind(array $tokens): Bound
    {
        $definition = Definition::for('demo')
            ->argument('table')
            ->option('all');

        return (new Binder($definition))->bind($tokens);
    }

    private static function rule(): OneOf
    {
        return new OneOf('table', 'all');
    }

    public function testAnEmptyTableIsNone(): void
    {
        $this->expectException(ArgumentOrOptionMissing::class);
        $this->expectExceptionMessage('give <table> or --all');

        self::rule()->check(self::bind(['']));
    }

    public function testBothBreakTheRule(): void
    {
        $this->expectException(ArgumentAndOptionGiven::class);
        $this->expectExceptionMessage('give <table> or --all, not both');

        self::rule()->check(self::bind(['users', '--all']));
    }

    public function testNoneBreaksTheRule(): void
    {
        $this->expectException(ArgumentOrOptionMissing::class);
        $this->expectExceptionMessageMatches('/^give <table> or --all$/');

        self::rule()->check(self::bind([]));
    }

    public function testOneOfThemPasses(): void
    {
        self::rule()->check(self::bind(['users']));
        self::rule()->check(self::bind(['--all']));

        $this->addToAssertionCount(1);
    }

    public function testTheHelpLine(): void
    {
        $this->assertSame('<table> or --all: one of them', self::rule()->line());
    }

    public function testTheRuleNamesAnArgumentAndAnOption(): void
    {
        $this->assertSame(['table'], self::rule()->arguments());
        $this->assertSame(['all'], self::rule()->options());
    }
}
