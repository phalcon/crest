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

namespace Crest\Tests\Unit\Console\Exceptions;

use Crest\Console\Exceptions\ArgumentAndOptionGiven;
use Crest\Console\Exceptions\ArgumentOrOptionMissing;
use Crest\Console\Exceptions\ChoicesOnAFlag;
use Crest\Console\Exceptions\ChoicesWithoutValues;
use Crest\Console\Exceptions\Exception;
use Crest\Console\Exceptions\ExclusiveOptions;
use Crest\Console\Exceptions\InvalidAnswer;
use Crest\Console\Exceptions\NoAnswer;
use Crest\Console\Exceptions\NothingToSelect;
use Crest\Console\Exceptions\OptionNeedsOption;
use Crest\Console\Exceptions\UndeclaredArgument;
use Crest\Console\Exceptions\UndeclaredOption;
use Crest\Console\Exceptions\UnknownChoice;
use Crest\Console\Exceptions\UnknownCommand;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use LogicException;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Each error of the console and of the rules has its own class. An error of
 * the user extends the console base. An error in the code of a command
 * extends LogicException, so that no catch of a console error catches it.
 */
final class ErrorsTest extends TestCase
{
    /**
     * @return iterable<string, array{Throwable, class-string, string}>
     */
    public static function errors(): iterable
    {
        yield 'invalid answer' => [new InvalidAnswer('bad default'), Exception::class, 'bad default'];
        yield 'no answer' => [new NoAnswer(), Exception::class, 'no answer; input ended'];
        yield 'nothing to select' => [new NothingToSelect(), Exception::class, 'there is nothing to select'];
        yield 'unknown command' => [new UnknownCommand('nope', null), Exception::class, "unknown command 'nope'"];
        yield 'unknown command with its package' => [
            new UnknownCommand('demo:run', 'vendor/demo'),
            Exception::class,
            "unknown command 'demo:run'; provided by vendor/demo",
        ];
        yield 'unknown choice' => [
            new UnknownChoice('responder', 'xml', 'json or view'),
            Exception::class,
            "unknown responder 'xml'; expected json or view",
        ];
        yield 'argument or option missing' => [
            new ArgumentOrOptionMissing('table', 'all'),
            Exception::class,
            'give <table> or --all',
        ];
        yield 'argument and option given' => [
            new ArgumentAndOptionGiven('table', 'all'),
            Exception::class,
            'give <table> or --all, not both',
        ];
        yield 'exclusive options' => [
            new ExclusiveOptions('stub', 'responder'),
            Exception::class,
            'pass --stub or --responder, not both',
        ];
        yield 'option needs option' => [
            new OptionNeedsOption('exclude', 'all'),
            Exception::class,
            '--exclude is only for --all',
        ];
        yield 'undeclared argument' => [
            new UndeclaredArgument('table', 'demo'),
            LogicException::class,
            "a rule names the argument '<table>', which 'demo' does not declare",
        ];
        yield 'undeclared option' => [
            new UndeclaredOption('driver', 'demo'),
            LogicException::class,
            "a rule names the option '--driver', which 'demo' does not declare",
        ];
        yield 'choices without values' => [
            new ChoicesWithoutValues('responder'),
            LogicException::class,
            "a Choices rule needs values: 'responder'",
        ];
        yield 'choices on a flag' => [
            new ChoicesOnAFlag('all'),
            LogicException::class,
            "a Choices rule needs an option with a value: '--all'",
        ];
    }

    /**
     * @return iterable<string, array{Throwable}>
     */
    public static function programmingErrors(): iterable
    {
        yield 'undeclared argument' => [new UndeclaredArgument('table', 'demo')];
        yield 'undeclared option' => [new UndeclaredOption('driver', 'demo')];
        yield 'choices without values' => [new ChoicesWithoutValues('responder')];
        yield 'choices on a flag' => [new ChoicesOnAFlag('all')];
    }

    /**
     * @dataProvider programmingErrors
     */
    public function testAProgrammingErrorIsNotAConsoleError(Throwable $error): void
    {
        $this->assertNotInstanceOf(ConsoleThrowable::class, $error);
    }

    /**
     * @param class-string $parent
     *
     * @dataProvider errors
     */
    public function testEachErrorHasItsParentAndItsText(Throwable $error, string $parent, string $message): void
    {
        $this->assertInstanceOf($parent, $error);
        $this->assertSame($message, $error->getMessage());
    }
}
