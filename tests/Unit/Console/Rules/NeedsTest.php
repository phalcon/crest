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

use Crest\Console\Exceptions\OptionNeedsOption;
use Crest\Console\Parsing\Binder;
use Crest\Console\Parsing\Bound;
use Crest\Console\Parsing\Definition;
use Crest\Console\Rules\Needs;
use PHPUnit\Framework\TestCase;

final class NeedsTest extends TestCase
{
    /**
     * @param list<string> $tokens
     */
    private static function bind(array $tokens): Bound
    {
        $definition = Definition::for('demo')
            ->option('all')
            ->option('exclude=s');

        return (new Binder($definition))->bind($tokens);
    }

    private static function rule(): Needs
    {
        return new Needs('exclude', 'all');
    }

    public function testAnEmptyOptionAlonePasses(): void
    {
        self::rule()->check(self::bind(['--exclude=']));

        $this->addToAssertionCount(1);
    }

    public function testTheHelpLine(): void
    {
        $this->assertSame('--exclude: only with --all', self::rule()->line());
    }

    public function testTheOptionAloneBreaksTheRule(): void
    {
        $this->expectException(OptionNeedsOption::class);
        $this->expectExceptionMessage('--exclude is only for --all');

        self::rule()->check(self::bind(['--exclude=migrations']));
    }

    public function testTheOptionWithTheNeededOptionPasses(): void
    {
        self::rule()->check(self::bind(['--exclude=migrations', '--all']));
        self::rule()->check(self::bind(['--all']));
        self::rule()->check(self::bind([]));

        $this->addToAssertionCount(1);
    }

    public function testTheRuleNamesTwoOptions(): void
    {
        $this->assertSame([], self::rule()->arguments());
        $this->assertSame(['exclude', 'all'], self::rule()->options());
    }
}
