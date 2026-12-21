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

namespace Crest\Tests\Database\Command\Guide;

use Crest\Command\Guide\ProjectTables;
use Crest\Project\Config;
use Crest\Project\ProjectSelector;
use Crest\Tests\Database\AbstractDatabaseTestCase;
use Crest\Tests\Support\GeneratesInAScratchProject;
use Crest\Tests\Support\Migrations\CustomerNamesViewMigration;
use Crest\Tests\Support\Migrations\CustomersMigration;
use Crest\Tests\Support\Migrations\UsersMigration;
use Crest\Tests\Support\Project\DatabaseFront;
use Crest\Tests\Support\Project\DataMapperFront;

/**
 * The tables that guide offers, through the db service of the project, on
 * each driver: the adapter of an MVC project, the DataMapper connection of
 * an ADR project. The list is sorted, and has no view.
 *
 * @group mysql
 * @group pgsql
 * @group sqlite
 */
final class ProjectTablesTest extends AbstractDatabaseTestCase
{
    use GeneratesInAScratchProject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->startScratchProject('project-tables');
        $this->createTables(UsersMigration::class, CustomersMigration::class, CustomerNamesViewMigration::class);
    }

    protected function tearDown(): void
    {
        $this->endScratchProject();
        parent::tearDown();
    }

    public function testAnAdrProjectGivesTheTables(): void
    {
        $this->writeCrestPhp("['flavor' => 'adr', 'bootstrap' => \\" . DataMapperFront::class . '::class]');

        $this->assertSame(
            ['customers', 'users'],
            ProjectTables::of(Config::discover(new ProjectSelector($this->root)))
        );
    }

    public function testAnMvcProjectGivesTheTables(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc', 'bootstrap' => \\" . DatabaseFront::class . '::class]');

        $this->assertSame(
            ['customers', 'users'],
            ProjectTables::of(Config::discover(new ProjectSelector($this->root)))
        );
    }
}
