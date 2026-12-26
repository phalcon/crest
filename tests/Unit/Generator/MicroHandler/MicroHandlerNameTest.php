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

namespace Crest\Tests\Unit\Generator\MicroHandler;

use Crest\Generator\MicroHandler\Exceptions\HandlerSuffixTwice;
use Crest\Generator\MicroHandler\Exceptions\HandlerWithoutName;
use Crest\Generator\MicroHandler\MicroHandlerName;
use PHPUnit\Framework\TestCase;

final class MicroHandlerNameTest extends TestCase
{
    /**
     * The name as typed, the class that it gives, and the prefix of the
     * handler. Micro calls the class by its name, so a lowercase name is not
     * a stop.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function prefixes(): iterable
    {
        yield 'one word' => ['Users', 'UsersHandler', '/users'];
        yield 'two words' => ['UserProfiles', 'UserProfilesHandler', '/user-profiles'];
        yield 'a lowercase first letter' => ['users', 'usersHandler', '/users'];
        yield 'an acronym' => ['APIKeys', 'APIKeysHandler', '/a-p-i-keys'];
        yield 'an underscore' => ['Send_Emails', 'Send_EmailsHandler', '/send_-emails'];
    }

    /**
     * @dataProvider prefixes
     */
    public function testAClassGivesItsPrefix(string $name, string $class, string $prefix): void
    {
        $this->assertSame($prefix, MicroHandlerName::prefix($name, $class));
    }

    public function testAClassThatIsOnlyTheSuffixStops(): void
    {
        $this->expectException(HandlerWithoutName::class);
        $this->expectExceptionMessage(
            "'Handler' gives Handler, with no name before 'Handler'; type a name like 'Users'"
        );

        MicroHandlerName::prefix('Handler', 'Handler');
    }

    public function testASuffixTwoTimesStops(): void
    {
        $this->expectException(HandlerSuffixTwice::class);
        $this->expectExceptionMessage(
            "'Usershandler' gives UsershandlerHandler, with 'Handler' twice; type the name without 'Handler'"
        );

        MicroHandlerName::prefix('Usershandler', 'UsershandlerHandler');
    }

    public function testTheSuffixIsHandler(): void
    {
        $this->assertSame('Handler', MicroHandlerName::SUFFIX);
    }
}
