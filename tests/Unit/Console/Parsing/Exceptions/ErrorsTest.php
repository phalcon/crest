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

namespace Crest\Tests\Unit\Console\Parsing\Exceptions;

use Crest\Console\Parsing\Exceptions\Exception;
use Crest\Console\Parsing\Exceptions\MissingArgument;
use Crest\Console\Parsing\Exceptions\MissingMode;
use Crest\Console\Parsing\Exceptions\OptionAlreadyDeclared;
use Crest\Console\Parsing\Exceptions\OptionNeedsValue;
use Crest\Console\Parsing\Exceptions\OptionTakesNoValue;
use Crest\Console\Parsing\Exceptions\RequiredAfterOptional;
use Crest\Console\Parsing\Exceptions\UnexpectedArgument;
use Crest\Console\Parsing\Exceptions\UnknownMode;
use Crest\Console\Parsing\Exceptions\UnknownOption;
use Crest\Contracts\Console\Parsing\Exceptions\ParsingThrowable;
use PHPUnit\Framework\TestCase;

/**
 * Each error of the parser has its own class, which extends the parsing
 * base. The constructor makes the text of the error.
 */
final class ErrorsTest extends TestCase
{
    /**
     * @return iterable<string, array{Exception, string}>
     */
    public static function errors(): iterable
    {
        yield 'required after optional' => [
            new RequiredAfterOptional('path', 'method'),
            "required argument 'path' cannot follow optional argument 'method'",
        ];
        yield 'already declared, long' => [
            new OptionAlreadyDeclared('--force'),
            "option '--force' is already declared",
        ];
        yield 'already declared, short' => [new OptionAlreadyDeclared('-f'), "option '-f' is already declared"];
        yield 'missing mode' => [new MissingMode('stub'), "option spec 'stub=' is missing a mode"];
        yield 'unknown mode' => [new UnknownMode('x'), "unknown option mode '=x'"];
        yield 'unknown option, long' => [new UnknownOption('--bogus'), "unknown option '--bogus'"];
        yield 'unknown option, short' => [new UnknownOption('-z'), "unknown option '-z'"];
        yield 'missing argument' => [new MissingArgument('path'), "missing required argument 'path'"];
        yield 'unexpected argument' => [new UnexpectedArgument('extra'), "unexpected argument 'extra'"];
        yield 'takes no value' => [new OptionTakesNoValue('force'), "option '--force' takes no value"];
        yield 'needs a value' => [new OptionNeedsValue('responder'), "option '--responder' requires a value"];
    }

    /**
     * @dataProvider errors
     */
    public function testEachErrorIsAParsingErrorWithItsText(Exception $error, string $message): void
    {
        $this->assertInstanceOf(Exception::class, $error);
        $this->assertInstanceOf(ParsingThrowable::class, $error);
        $this->assertSame($message, $error->getMessage());
    }
}
