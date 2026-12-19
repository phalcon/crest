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

namespace Crest\Tests\Unit\Contracts;

use Crest\Console\Exceptions\Exception;
use Crest\Console\Parsing\Exceptions\Exception as ParsingException;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\Console\Parsing\Exceptions\ParsingThrowable;
use Crest\Contracts\CrestThrowable;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

use function is_subclass_of;

/**
 * The throwable interfaces. The console has its own, so that it uses no
 * class of crest.
 */
final class ThrowablesTest extends TestCase
{
    public function testTheConsoleErrorIsAConsoleThrowable(): void
    {
        $error = new Exception('stop');

        $this->assertInstanceOf(ConsoleThrowable::class, $error);
        $this->assertNotInstanceOf(RuntimeException::class, $error);
    }

    public function testTheConsoleThrowablesAreNotCrestThrowables(): void
    {
        $this->assertFalse(is_subclass_of(ConsoleThrowable::class, CrestThrowable::class));
        $this->assertFalse(is_subclass_of(ParsingThrowable::class, CrestThrowable::class));
    }

    public function testTheCrestThrowableIsAThrowable(): void
    {
        $this->assertTrue(is_subclass_of(CrestThrowable::class, Throwable::class));
    }

    public function testTheParsingErrorIsAParsingThrowable(): void
    {
        $error = new ParsingException('unknown option');

        $this->assertInstanceOf(ParsingThrowable::class, $error);
        $this->assertNotInstanceOf(RuntimeException::class, $error);
    }
}
