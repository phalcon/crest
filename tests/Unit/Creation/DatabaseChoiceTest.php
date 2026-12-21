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

namespace Crest\Tests\Unit\Creation;

use Crest\Creation\DatabaseChoice;
use Crest\Creation\Exceptions\UnknownDatabase;
use PHPUnit\Framework\TestCase;

/**
 * The choices of `crest new --database` (#54): the list of the question, and
 * the choice of a given value.
 */
final class DatabaseChoiceTest extends TestCase
{
    public function testAnUnknownValueStops(): void
    {
        $this->expectException(UnknownDatabase::class);
        $this->expectExceptionMessage("unknown database 'Oracle'; expected none, mariadb, mysql, pgsql or sqlite");

        DatabaseChoice::select('Oracle');
    }

    public function testAValueInCapitalsStops(): void
    {
        // The rules of the command give the value as the list spells it.
        $this->expectException(UnknownDatabase::class);
        $this->expectExceptionMessage("unknown database 'MariaDB'; expected none, mariadb, mysql, pgsql or sqlite");

        DatabaseChoice::select('MariaDB');
    }

    public function testAValueOfTheListIsAccepted(): void
    {
        $this->assertSame(DatabaseChoice::MARIADB, DatabaseChoice::select('mariadb'));
        $this->assertSame(DatabaseChoice::NONE, DatabaseChoice::select('none'));
    }

    public function testTheQuestionHasEachChoiceOneTimeWithNoneFirst(): void
    {
        $this->assertSame(['none', 'mariadb', 'mysql', 'pgsql', 'sqlite'], DatabaseChoice::names());
    }
}
