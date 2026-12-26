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

namespace Crest\Tests\Database\Command\Make;

use Crest\Tests\Database\AbstractDatabaseTestCase;
use Crest\Tests\Support\Migrations\CustomersMigration;
use Crest\Tests\Support\Migrations\InvoicesMigration;
use Crest\Tests\Support\Migrations\OddMigration;
use Crest\Tests\Support\Migrations\UsersMigration;
use Crest\Tests\Support\Project\DatabaseFront;
use Crest\Tests\Support\Project\HiddenTableFront;
use Crest\Tests\Support\Project\NoKeyReadFront;
use Crest\Tests\Support\RunsMakeModel;
use Phalcon\Di\Di;

use function file_get_contents;

use const PHP_EOL;

/**
 * make:model on SQLite. NoKeyReadFront stops when crest reads the keys, so it
 * shows that make:model <table> checks the table first (#52).
 * ModelCommandCompositeKeyTest has the composite key (#87).
 *
 * @group sqlite
 */
final class ModelCommandSqliteTest extends AbstractDatabaseTestCase
{
    use RunsMakeModel;

    private const MODELS = "['schema' => 'crest_billing']";

    private const NO_SCHEMAS = "crest.php: models.schema is 'crest_billing', but SQLite has no schemas; remove the key";

    protected function setUp(): void
    {
        parent::setUp();
        $this->startScratchProject('make-model');
    }

    protected function tearDown(): void
    {
        // A boot makes a DI, and the first DI of the process is the default.
        Di::reset();
        $this->endScratchProject();
        parent::tearDown();
    }

    public function testACliProjectGetsItsModel(): void
    {
        // A CLI project has models, as an MVC project (#12).
        $this->writeCrestPhp("['flavor' => 'cli', 'bootstrap' => \\" . DatabaseFront::class . '::class]');
        $this->createTables(UsersMigration::class);

        $status = $this->runCommand(['users']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            "namespace App\\Models;\n",
            (string) file_get_contents($this->root . '/src/Models/Users.php')
        );
        $this->assertStringContainsString(
            "namespace App\\Models\\Base;\n",
            (string) file_get_contents($this->root . '/src/Models/Base/UsersBase.php')
        );
    }

    public function testAColumnThatIsNotAPropertyNameStopsBeforeTheKeys(): void
    {
        $this->front(NoKeyReadFront::class);
        $this->createTables(OddMigration::class);

        $this->assertStops(
            ['odd'],
            "column 'first name' of table 'odd' is not a usable property name; "
            . 'give it one with --property="first name=<name>"'
        );
    }

    public function testAKeyToATableThatDoesNotExistGivesARelation(): void
    {
        // SQLite has no schemas, so crest does not split the keys (#69, spec
        // 3.6): a key to a table that does not exist still gives a relation.
        $this->front(DatabaseFront::class);
        $this->createTables(InvoicesMigration::class);

        $status = $this->runCommand(['invoices']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            "        \$this->belongsTo(\n"
            . "            'customer_id',\n"
            . "            \\App\\Models\\Customers::class,\n",
            (string) file_get_contents($this->root . '/src/Models/Base/InvoicesBase.php')
        );
    }

    public function testAMicroProjectGetsAModel(): void
    {
        // A Micro project has models, as an MVC project (#17).
        $this->writeCrestPhp("['flavor' => 'micro', 'bootstrap' => \\" . DatabaseFront::class . '::class]');
        $this->createTables(UsersMigration::class);

        $status = $this->runCommand(['users']);

        $this->assertSame(0, $status);
        $this->assertStringContainsString(
            "namespace App\\Models;\n",
            (string) file_get_contents($this->root . '/src/Models/Users.php')
        );
        $this->assertStringContainsString(
            "namespace App\\Models\\Base;\n",
            (string) file_get_contents($this->root . '/src/Models/Base/UsersBase.php')
        );
    }

    public function testAMissingTableStopsBeforeTheKeys(): void
    {
        $this->front(NoKeyReadFront::class);

        $this->assertStops(['nothing'], "table 'nothing' was not found in the database of the 'db' service");
    }

    public function testASchemaStopsAllOnSqlite(): void
    {
        $this->front(DatabaseFront::class, self::MODELS);
        $this->createTables(UsersMigration::class);

        $this->assertStops(['--all'], self::NO_SCHEMAS);
    }

    public function testASchemaStopsOnSqlite(): void
    {
        $this->front(DatabaseFront::class, self::MODELS);
        $this->createTables(UsersMigration::class);

        $this->assertStops(['users'], self::NO_SCHEMAS);
    }

    public function testATableThatIsNotFoundFailsOnlyItsTableWithAll(): void
    {
        $this->front(HiddenTableFront::class);
        $this->createTables(CustomersMigration::class, UsersMigration::class);

        $status = $this->runCommand(['--all']);
        $reason = "table 'customers' was not found in the database of the 'db' service";

        $this->assertSame(1, $status);
        $this->assertSame(
            'Table customers' . PHP_EOL
            . 'Failed: ' . $reason . PHP_EOL
            . PHP_EOL
            . 'Table users' . PHP_EOL
            . 'Created ' . $this->root . '/src/Models/Base/UsersBase.php' . PHP_EOL
            . 'No relations for users: the table has no foreign keys, and no foreign keys point to it. '
            . 'Relations come only from foreign keys.' . PHP_EOL
            . 'Created ' . $this->root . '/src/Models/Users.php' . PHP_EOL
            . PHP_EOL
            . '2 tables: 1 model created, 0 kept, 1 failed.' . PHP_EOL
            . 'Failed tables:' . PHP_EOL
            . '  customers: ' . $reason . PHP_EOL,
            $this->readStdout()
        );
        $this->assertSame('', $this->readStderr());
    }
}
