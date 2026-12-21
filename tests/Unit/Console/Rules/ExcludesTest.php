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

use Crest\Console\Exceptions\ExclusiveOptions;
use Crest\Console\Parsing\Binder;
use Crest\Console\Parsing\Bound;
use Crest\Console\Parsing\Definition;
use Crest\Console\Rules\Excludes;
use PHPUnit\Framework\TestCase;

final class ExcludesTest extends TestCase
{
    /**
     * @param list<string> $tokens
     */
    private static function bind(array $tokens): Bound
    {
        $definition = Definition::for('demo')
            ->option('responder=s', '', 'json')
            ->option('stub=s');

        return (new Binder($definition))->bind($tokens);
    }

    private static function rule(): Excludes
    {
        return new Excludes('stub', 'responder');
    }

    public function testAnEmptyStubWithAResponderPasses(): void
    {
        self::rule()->check(self::bind(['--stub=', '--responder=view']));

        $this->addToAssertionCount(1);
    }

    public function testBothOptionsBreakTheRule(): void
    {
        $this->expectException(ExclusiveOptions::class);
        $this->expectExceptionMessage('pass --stub or --responder, not both');

        self::rule()->check(self::bind(['--stub=custom', '--responder=view']));
    }

    public function testOneOptionOrNonePasses(): void
    {
        self::rule()->check(self::bind(['--stub=custom']));
        self::rule()->check(self::bind(['--responder=view']));
        self::rule()->check(self::bind([]));

        $this->addToAssertionCount(1);
    }

    public function testTheHelpLine(): void
    {
        $this->assertSame('--stub, --responder: not both', self::rule()->line());
    }

    public function testTheRuleNamesTwoOptions(): void
    {
        $this->assertSame([], self::rule()->arguments());
        $this->assertSame(['stub', 'responder'], self::rule()->options());
    }
}
