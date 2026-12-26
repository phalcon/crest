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
use Crest\Contracts\Catalog\Exceptions\CatalogThrowable;
use Crest\Contracts\Command\Exceptions\CommandThrowable;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\Console\Parsing\Exceptions\ParsingThrowable;
use Crest\Contracts\Creation\Exceptions\CreationThrowable;
use Crest\Contracts\CrestThrowable;
use Crest\Contracts\Database\Exceptions\DatabaseThrowable;
use Crest\Contracts\Generator\Action\Exceptions\ActionThrowable;
use Crest\Contracts\Generator\Controller\Exceptions\ControllerThrowable;
use Crest\Contracts\Generator\MicroHandler\Exceptions\MicroHandlerThrowable;
use Crest\Contracts\Generator\Model\Exceptions\ModelThrowable;
use Crest\Contracts\Generator\Scaffold\Exceptions\ScaffoldThrowable;
use Crest\Contracts\Generator\Task\Exceptions\TaskThrowable;
use Crest\Contracts\HandOff\Exceptions\HandOffThrowable;
use Crest\Contracts\Process\Exceptions\ProcessThrowable;
use Crest\Contracts\Project\Exceptions\ProjectThrowable;
use Crest\Contracts\Stub\Exceptions\StubThrowable;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use RuntimeException;
use Throwable;

use function is_subclass_of;

/**
 * The throwable interfaces. The console has its own, so that it uses no
 * class of crest.
 */
final class ThrowablesTest extends TestCase
{
    public function testTheActionThrowableIsACrestThrowable(): void
    {
        $this->assertTrue((new ReflectionClass(ActionThrowable::class))->implementsInterface(CrestThrowable::class));
    }

    public function testTheCatalogThrowableIsACrestThrowable(): void
    {
        $this->assertTrue((new ReflectionClass(CatalogThrowable::class))->implementsInterface(CrestThrowable::class));
    }

    public function testTheCommandThrowableIsACrestThrowable(): void
    {
        $this->assertTrue(
            (new ReflectionClass(CommandThrowable::class))->implementsInterface(CrestThrowable::class)
        );
    }

    public function testTheConsoleErrorIsAConsoleThrowable(): void
    {
        $error = new Exception('stop');

        $this->assertInstanceOf(ConsoleThrowable::class, $error);
        $this->assertFalse((new ReflectionClass(Exception::class))->isSubclassOf(RuntimeException::class));
    }

    public function testTheConsoleThrowablesAreNotCrestThrowables(): void
    {
        $this->assertFalse(is_subclass_of(ConsoleThrowable::class, CrestThrowable::class));
        $this->assertFalse(is_subclass_of(ParsingThrowable::class, CrestThrowable::class));
    }

    public function testTheControllerThrowableIsACrestThrowable(): void
    {
        $this->assertTrue(
            (new ReflectionClass(ControllerThrowable::class))->implementsInterface(CrestThrowable::class)
        );
    }

    public function testTheCreationThrowableIsACrestThrowable(): void
    {
        $this->assertTrue((new ReflectionClass(CreationThrowable::class))->implementsInterface(CrestThrowable::class));
    }

    public function testTheCrestThrowableIsAThrowable(): void
    {
        $this->assertTrue((new ReflectionClass(CrestThrowable::class))->implementsInterface(Throwable::class));
    }

    public function testTheDatabaseThrowableIsACrestThrowable(): void
    {
        $this->assertTrue((new ReflectionClass(DatabaseThrowable::class))->implementsInterface(CrestThrowable::class));
    }

    public function testTheHandOffThrowableIsACrestThrowable(): void
    {
        $this->assertTrue((new ReflectionClass(HandOffThrowable::class))->implementsInterface(CrestThrowable::class));
    }

    public function testTheMicroHandlerThrowableIsACrestThrowable(): void
    {
        $this->assertTrue(
            (new ReflectionClass(MicroHandlerThrowable::class))->implementsInterface(CrestThrowable::class)
        );
    }

    public function testTheModelThrowableIsACrestThrowable(): void
    {
        $this->assertTrue((new ReflectionClass(ModelThrowable::class))->implementsInterface(CrestThrowable::class));
    }

    public function testTheParsingErrorIsAParsingThrowable(): void
    {
        $error = new ParsingException('unknown option');

        $this->assertInstanceOf(ParsingThrowable::class, $error);
        $this->assertFalse((new ReflectionClass(ParsingException::class))->isSubclassOf(RuntimeException::class));
    }

    public function testTheProcessThrowableIsACrestThrowable(): void
    {
        $this->assertTrue((new ReflectionClass(ProcessThrowable::class))->implementsInterface(CrestThrowable::class));
    }

    public function testTheProjectThrowableIsACrestThrowable(): void
    {
        $this->assertTrue((new ReflectionClass(ProjectThrowable::class))->implementsInterface(CrestThrowable::class));
    }

    public function testTheScaffoldThrowableIsACrestThrowable(): void
    {
        $this->assertTrue(
            (new ReflectionClass(ScaffoldThrowable::class))->implementsInterface(CrestThrowable::class)
        );
    }

    public function testTheStubThrowableIsACrestThrowable(): void
    {
        $this->assertTrue((new ReflectionClass(StubThrowable::class))->implementsInterface(CrestThrowable::class));
    }

    public function testTheTaskThrowableIsACrestThrowable(): void
    {
        $this->assertTrue((new ReflectionClass(TaskThrowable::class))->implementsInterface(CrestThrowable::class));
    }
}
