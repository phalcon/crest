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

namespace Crest\Tests\Unit\Database\Exceptions;

use Closure;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\Database\Exceptions\DatabaseThrowable;
use Crest\Database\Exceptions\CompositePrimaryKey;
use Crest\Database\Exceptions\DbServiceFailed;
use Crest\Database\Exceptions\Exception;
use Crest\Database\Exceptions\NoAdapterService;
use Crest\Database\Exceptions\NoConnectionService;
use Crest\Database\Exceptions\NoPrimaryKey;
use Crest\Database\Exceptions\NotAConnection;
use Crest\Database\Exceptions\NotAContainer;
use Crest\Database\Exceptions\NotADiContainer;
use Crest\Database\Exceptions\NotAnAdapter;
use Crest\Database\Exceptions\SchemaNotRead;
use Crest\Database\Exceptions\TableInAnotherSchema;
use Crest\Database\Exceptions\TableNotFound;
use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;
use Throwable;

/**
 * Each error of the database component has its own class. Each one extends
 * the database base, so a catch of DatabaseThrowable catches it. It is not a
 * console error.
 */
final class ErrorsTest extends TestCase
{
    /**
     * The errors of errors(), with no parent and no text.
     *
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function databaseErrors(): iterable
    {
        foreach (self::errors() as $name => [$make]) {
            yield $name => [$make];
        }
    }

    /**
     * The test makes each error, not the provider: PHPUnit counts no
     * coverage in a data provider.
     *
     * @return iterable<string, array{Closure(): Throwable, class-string, string}>
     */
    public static function errors(): iterable
    {
        yield 'not a DI container' => [
            static fn (): Throwable => new NotADiContainer(new stdClass()),
            Exception::class,
            'stdClass is not a Phalcon DI container; make:model needs the DI of an MVC project',
        ];
        yield 'not a container' => [
            static fn (): Throwable => new NotAContainer(new stdClass()),
            Exception::class,
            'stdClass is not a Phalcon container; make:repository needs the container of an ADR project',
        ];
        yield 'no adapter service' => [
            static fn (): Throwable => new NoAdapterService(),
            Exception::class,
            "the project container has no 'db' service; add a database with crest make:database <driver> "
            . '(mariadb, mysql, pgsql or sqlite), or register a Phalcon database adapter as db',
        ];
        yield 'no connection service' => [
            static fn (): Throwable => new NoConnectionService(),
            Exception::class,
            "the project container has no 'db' service; add a database with crest make:database <driver> "
            . '(mariadb, mysql, pgsql or sqlite), or register a Phalcon\DataMapper\Pdo\Connection with the '
            . 'alias db',
        ];
        yield 'db service failed' => [
            static fn (): Throwable => new DbServiceFailed(new RuntimeException('no server')),
            Exception::class,
            "the 'db' service failed: no server",
        ];
        yield 'not an adapter' => [
            static fn (): Throwable => new NotAnAdapter(new stdClass()),
            Exception::class,
            "the 'db' service is stdClass, not a Phalcon database adapter",
        ];
        yield 'not a connection' => [
            static fn (): Throwable => new NotAConnection('dsn'),
            Exception::class,
            "the 'db' service is string, not a Phalcon\DataMapper\Pdo\Connection",
        ];
        yield 'table not found' => [
            static fn (): Throwable => new TableNotFound('users'),
            Exception::class,
            "table 'users' was not found in the database of the 'db' service",
        ];
        yield 'table not found in a schema' => [
            static fn (): Throwable => new TableNotFound('users', 'billing'),
            Exception::class,
            "table 'users' was not found in the schema 'billing' of the 'db' service",
        ];
        yield 'table in another schema' => [
            static fn (): Throwable => new TableInAnotherSchema(
                new TableNotFound('invoices', 'public'),
                ['audit.invoices', 'crm.invoices']
            ),
            Exception::class,
            "table 'invoices' was not found in the schema 'public' of the 'db' service; "
            . 'did you mean audit.invoices, crm.invoices?',
        ];
        yield 'no primary key for a scaffold' => [
            static fn (): Throwable => new NoPrimaryKey('logs', 'make:scaffold'),
            Exception::class,
            "table 'logs' has no primary key; make:scaffold needs one",
        ];
        yield 'no primary key for a repository' => [
            static fn (): Throwable => new NoPrimaryKey('logs', 'make:repository'),
            Exception::class,
            "table 'logs' has no primary key; make:repository needs one",
        ];
        yield 'composite primary key for a scaffold' => [
            static fn (): Throwable => new CompositePrimaryKey('pairs', 'make:scaffold'),
            Exception::class,
            "table 'pairs' has a composite primary key; make:scaffold needs one column",
        ];
        yield 'composite primary key for a repository' => [
            static fn (): Throwable => new CompositePrimaryKey('pairs', 'make:repository'),
            Exception::class,
            "table 'pairs' has a composite primary key; make:repository needs one column",
        ];
        yield 'schema not read' => [
            static fn (): Throwable => new SchemaNotRead(new PDOException('no schema'), 'billing'),
            Exception::class,
            "the schema 'billing' cannot be read: no schema",
        ];
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider databaseErrors
     */
    public function testADatabaseErrorIsADatabaseThrowableAndNotAConsoleError(Closure $make): void
    {
        $error = $make();

        $this->assertInstanceOf(DatabaseThrowable::class, $error);
        $this->assertNotInstanceOf(ConsoleThrowable::class, $error);
    }

    public function testDbServiceFailedKeepsThePreviousError(): void
    {
        $previous = new RuntimeException('no server');
        $error    = new DbServiceFailed($previous);

        $this->assertSame(0, $error->getCode());
        $this->assertSame($previous, $error->getPrevious());
    }

    /**
     * @param Closure(): Throwable $make
     * @param class-string         $parent
     *
     * @dataProvider errors
     */
    public function testEachErrorHasItsParentAndItsText(Closure $make, string $parent, string $message): void
    {
        $error = $make();

        $this->assertInstanceOf($parent, $error);
        $this->assertSame($message, $error->getMessage());
    }

    public function testSchemaNotReadKeepsThePreviousError(): void
    {
        $previous = new PDOException('no schema');
        $error    = new SchemaNotRead($previous, 'billing');

        $this->assertSame(0, $error->getCode());
        $this->assertSame($previous, $error->getPrevious());
    }

    public function testTableInAnotherSchemaKeepsThePreviousError(): void
    {
        $previous = new TableNotFound('invoices', 'public');
        $error    = new TableInAnotherSchema($previous, ['crm.invoices']);

        $this->assertSame(0, $error->getCode());
        $this->assertSame($previous, $error->getPrevious());
    }
}
