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

namespace Crest\Tests\Unit\Console;

use Crest\Console\CommandLine;
use PHPUnit\Framework\TestCase;

use function fclose;
use function implode;
use function is_resource;
use function proc_close;
use function proc_open;
use function stream_get_contents;

use const PHP_OS_FAMILY;

final class CommandLineTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function posixParts(): iterable
    {
        yield 'a plain word' => ['invoices', 'invoices'];
        yield 'a backslash' => ['App\\Models', "'App\\Models'"];
        yield 'the value of an option' => ['--namespace=App\\Models', "--namespace='App\\Models'"];
        yield 'a single quote' => ["it's", "'it'\\''s'"];
        yield 'an empty token' => ['', "''"];
        yield 'commas' => ['--exclude=a,b', '--exclude=a,b'];
        yield 'braces' => ['/company/{id}', "'/company/{id}'"];
        yield 'a leading dash' => ['-x', '-x'];
        yield 'an empty value' => ['--name=', "--name=''"];
        yield 'a space' => ['a b', "'a b'"];
        yield 'an at sign' => ['user@host', 'user@host'];
        yield 'a leading equals sign' => ['=ls', "'=ls'"];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function windowsParts(): iterable
    {
        yield 'a backslash' => ['App\\Models', '"App\\Models"'];
        yield 'commas' => ['--exclude=a,b', '--exclude="a,b"'];
        yield 'an at sign' => ['user@host', '"user@host"'];
        yield 'a double quote' => ['say "hi"', '"say \\"hi\\""'];
        yield 'an empty token' => ['', '""'];
        yield 'a plain word' => ['invoices', 'invoices'];
        yield 'a trailing backslash' => ['App\\Models\\', '"App\\Models\\\\"'];
    }

    public function testAPosixLineIsAlwaysExact(): void
    {
        $this->assertTrue((new CommandLine(false))->isExact(['say "hi"']));
    }

    public function testAWindowsLineWithADoubleQuoteIsNotExact(): void
    {
        $line = new CommandLine(true);

        $this->assertFalse($line->isExact(['App\\Models', 'say "hi"']));
        $this->assertTrue($line->isExact(['App\\Models']));
    }

    public function testEachTokenComesBackFromTheShell(): void
    {
        if ('Windows' === PHP_OS_FAMILY) {
            $this->markTestSkipped('The test runs the POSIX sh.');
        }

        $tokens = [
            'App\\Models',
            "it's",
            'a b',
            '$HOME',
            '`id`',
            '*',
            '~',
            '{a,b}',
            '!x',
            '#c',
            '-x',
            '',
            '--namespace=App\\Models',
            '--exclude=a b',
            'café',
        ];

        $line    = (new CommandLine(false))->format('crest', 'make:model', $tokens);
        $process = proc_open(['sh', '-c', "printf '%s\\n' " . $line], [1 => ['pipe', 'w']], $pipes);

        $this->assertTrue(is_resource($process));

        $printed = (string) stream_get_contents($pipes[1]);

        fclose($pipes[1]);
        proc_close($process);

        $this->assertSame(implode("\n", ['crest', 'make:model', ...$tokens]) . "\n", $printed);
    }

    /**
     * @dataProvider posixParts
     */
    public function testPosixQuotes(string $token, string $printed): void
    {
        $this->assertSame(
            'crest make:model ' . $printed,
            (new CommandLine(false))->format('crest', 'make:model', [$token])
        );
    }

    public function testTheDefaultRuleIsTheRuleOfThisSystem(): void
    {
        // A comma needs quotes on Windows only.
        $expected = 'Windows' === PHP_OS_FAMILY ? 'crest x "a,b"' : 'crest x a,b';

        $this->assertSame($expected, (new CommandLine())->format('crest', 'x', ['a,b']));
    }

    public function testTheProgramIsQuotedToo(): void
    {
        $this->assertSame("'my tools/crest' list", (new CommandLine(false))->format('my tools/crest', 'list', []));
    }

    /**
     * @dataProvider windowsParts
     */
    public function testWindowsQuotes(string $token, string $printed): void
    {
        $this->assertSame(
            'crest make:model ' . $printed,
            (new CommandLine(true))->format('crest', 'make:model', [$token])
        );
    }
}
