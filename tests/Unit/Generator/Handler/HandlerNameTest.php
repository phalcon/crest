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

namespace Crest\Tests\Unit\Generator\Handler;

use Crest\Generator\Handler\HandlerName;
use PHPUnit\Framework\TestCase;

final class HandlerNameTest extends TestCase
{
    /**
     * The stem, and its words. The words do not have to give the stem again.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function dashed(): iterable
    {
        yield 'one word' => ['Users', 'users'];
        yield 'two words' => ['UserProfiles', 'user-profiles'];
        yield 'a first letter in lower case' => ['users', 'users'];
        yield 'a word in capitals' => ['APIKeys', 'a-p-i-keys'];
        yield 'an underscore' => ['Send_Emails', 'send_-emails'];
        yield 'empty' => ['', ''];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function names(): iterable
    {
        yield 'one word' => ['Users', 'users'];
        yield 'two words' => ['UserProfiles', 'user-profiles'];
        yield 'a word in capitals' => ['APIKeys', 'a-p-i-keys'];
        yield 'a first letter that is not ASCII' => ['Ünits', 'Ünits'];
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function suffixes(): iterable
    {
        yield 'the suffix' => ['UsersController', 'Controller', true];
        yield 'the suffix in lower case' => ['Userscontroller', 'Controller', true];
        yield 'another suffix in lower case' => ['Cleanuptask', 'Task', true];
        yield 'no suffix' => ['Users', 'Controller', false];
        yield 'only the suffix' => ['Controller', 'Controller', true];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unknown(): iterable
    {
        yield 'empty' => [''];
        yield 'a first letter in lower case' => ['users'];
        yield 'an underscore' => ['User_Profiles'];
        yield 'two words in camel case' => ['userProfiles'];
    }

    /**
     * @dataProvider names
     */
    public function testAStemGivesItsName(string $stem, string $name): void
    {
        $this->assertSame($name, HandlerName::of($stem));
    }

    /**
     * @dataProvider unknown
     */
    public function testAStemThatTheDispatcherCannotFindGivesNull(string $stem): void
    {
        $this->assertNull(HandlerName::of($stem));
    }

    /**
     * @dataProvider dashed
     */
    public function testDashedGivesTheWordsOfTheStem(string $stem, string $words): void
    {
        $this->assertSame($words, HandlerName::dashed($stem));
    }

    /**
     * @dataProvider suffixes
     */
    public function testRepeatsFindsTheSuffixInAnyCase(string $stem, string $suffix, bool $repeats): void
    {
        $this->assertSame($repeats, HandlerName::repeats($stem, $suffix));
    }
}
