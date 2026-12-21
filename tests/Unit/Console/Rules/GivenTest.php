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

use Crest\Console\Parsing\Binder;
use Crest\Console\Parsing\Bound;
use Crest\Console\Parsing\Definition;
use Crest\Console\Rules\Given;
use PHPUnit\Framework\TestCase;

final class GivenTest extends TestCase
{
    /**
     * @param list<string> $tokens
     */
    private static function bind(array $tokens): Bound
    {
        $definition = Definition::for('demo')
            ->argument('table')
            ->option('all')
            ->option('responder=s', '', 'json')
            ->option('stub=s');

        return (new Binder($definition))->bind($tokens);
    }

    public function testAFlagIsGiven(): void
    {
        $this->assertTrue(Given::option(self::bind(['--all']), 'all'));
    }

    public function testAnArgumentWithAnEmptyValueIsNotGiven(): void
    {
        $this->assertFalse(Given::argument(self::bind(['']), 'table'));
    }

    public function testAnArgumentWithAValueIsGiven(): void
    {
        $this->assertTrue(Given::argument(self::bind(['users']), 'table'));
    }

    public function testAnArgumentWithNoValueIsNotGiven(): void
    {
        $this->assertFalse(Given::argument(self::bind([]), 'table'));
    }

    public function testAnOptionThatTheUserDidNotGiveIsNotGiven(): void
    {
        $this->assertFalse(Given::option(self::bind([]), 'responder'));
        $this->assertFalse(Given::option(self::bind([]), 'all'));
    }

    public function testAnOptionWithAnEmptyValueIsNotGiven(): void
    {
        $this->assertFalse(Given::option(self::bind(['--stub=']), 'stub'));
    }

    public function testAnOptionWithAValueIsGiven(): void
    {
        $this->assertTrue(Given::option(self::bind(['--stub=custom']), 'stub'));
    }
}
