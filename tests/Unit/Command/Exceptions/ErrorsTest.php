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

namespace Crest\Tests\Unit\Command\Exceptions;

use Closure;
use Crest\Command\Exceptions\AutoloaderNotFound;
use Crest\Command\Exceptions\EventsManagerReplaced;
use Crest\Command\Exceptions\Exception;
use Crest\Command\Exceptions\FlavorNotSupported;
use Crest\Command\Exceptions\FlavorOnlyForProjectStubs;
use Crest\Command\Exceptions\GuideNeedsATerminal;
use Crest\Command\Exceptions\ModuleNeedsMvc;
use Crest\Command\Exceptions\NoEventsManager;
use Crest\Command\Exceptions\NotAPhalconContainer;
use Crest\Command\Exceptions\NotAStubName;
use Crest\Command\Exceptions\ResponderNotChecked;
use Crest\Command\Exceptions\RouterNotFound;
use Crest\Command\Exceptions\ServeNeedsAWebFlavor;
use Crest\Command\Exceptions\ServicesNotListable;
use Crest\Command\Exceptions\StubNotPackaged;
use Crest\Contracts\Command\Exceptions\CommandThrowable;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\CrestThrowable;
use LogicException;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * The errors of the commands: each one has its own class, with the text of
 * 1.x.
 */
final class ErrorsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function commandErrors(): iterable
    {
        foreach (self::errors() as $name => [$make]) {
            yield $name => [$make];
        }
    }

    /**
     * @return iterable<string, array{Closure(): Throwable, class-string, string}>
     */
    public static function errors(): iterable
    {
        yield 'autoloader not found' => [
            static fn (): Throwable => new AutoloaderNotFound('/app/vendor/autoload.php'),
            Exception::class,
            '/app/vendor/autoload.php was not found; run composer install first',
        ];
        yield 'events manager replaced' => [
            static fn (): Throwable => new EventsManagerReplaced(),
            Exception::class,
            'Phalcon\\Events\\Manager resolved to something else',
        ];
        yield 'flavor not supported' => [
            static fn (): Throwable => new FlavorNotSupported('make:action', 'mvc', ['adr']),
            Exception::class,
            "make:action does not support the 'mvc' flavor of this project; it supports: adr",
        ];
        yield 'flavor not supported, two flavors' => [
            static fn (): Throwable => new FlavorNotSupported('make:model', 'adr', ['cli', 'mvc']),
            Exception::class,
            "make:model does not support the 'adr' flavor of this project; it supports: cli, mvc",
        ];
        yield 'flavor only for project stubs' => [
            static fn (): Throwable => new FlavorOnlyForProjectStubs(),
            Exception::class,
            '--flavor is only for a project stub; in a project, the flavor comes from crest.php',
        ];
        yield 'guide needs a terminal' => [
            static fn (): Throwable => new GuideNeedsATerminal(),
            Exception::class,
            'guide asks questions; run it in a terminal, without --no-interaction',
        ];
        yield 'module needs mvc' => [
            static fn (): Throwable => new ModuleNeedsMvc('make:model', 'cli'),
            Exception::class,
            "make:model --module needs the 'mvc' flavor; this project has the 'cli' flavor",
        ];
        yield 'no events manager' => [
            static fn (): Throwable => new NoEventsManager(),
            Exception::class,
            'the bootstrap registers no Phalcon\\Events\\Manager; without one there are no listeners to list',
        ];
        yield 'not a phalcon container' => [
            static fn (): Throwable => new NotAPhalconContainer('stdClass'),
            Exception::class,
            'stdClass is not a Phalcon container',
        ];
        yield 'not a stub name' => [
            static fn (): Throwable => new NotAStubName('../x'),
            Exception::class,
            "'../x' is not a stub name",
        ];
        yield 'router not found' => [
            static fn (): Throwable => new RouterNotFound('/app/.htrouter.php'),
            Exception::class,
            '/app/.htrouter.php was not found; serve uses the router script that crest new writes',
        ];
        yield 'serve needs a web flavor' => [
            static fn (): Throwable => new ServeNeedsAWebFlavor('cli'),
            Exception::class,
            "serve does not support the 'cli' flavor of this project: it has no web server; "
            . 'run a task with php cli.php main',
        ];
        yield 'services not listable' => [
            static fn (): Throwable => new ServicesNotListable('App\\Container'),
            Exception::class,
            'App\\Container cannot list its services',
        ];
        yield 'stub not packaged' => [
            static fn (): Throwable => new StubNotPackaged('adr', 'nope', ''),
            Exception::class,
            "stub 'adr/nope' is not packaged",
        ];
        yield 'stub not packaged, with a hint' => [
            static fn (): Throwable => new StubNotPackaged(
                'adr',
                'project-phtml-layout',
                '; the mvc flavor has it: pass --flavor=mvc'
            ),
            Exception::class,
            "stub 'adr/project-phtml-layout' is not packaged; the mvc flavor has it: pass --flavor=mvc",
        ];
    }

    /**
     * An error in the code that calls a command.
     *
     * @return iterable<string, array{Closure(): Throwable, string}>
     */
    public static function programmingErrors(): iterable
    {
        yield 'responder not checked' => [
            static fn (): Throwable => new ResponderNotChecked('feed'),
            "responder 'feed' was not checked; make:action runs through the kernel",
        ];
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider commandErrors
     */
    public function testACommandErrorIsACommandThrowableAndNotAConsoleError(Closure $make): void
    {
        $error = $make();

        $this->assertInstanceOf(CommandThrowable::class, $error);
        $this->assertNotInstanceOf(ConsoleThrowable::class, $error);
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider programmingErrors
     */
    public function testAProgrammingErrorIsALogicExceptionAndNotACrestError(Closure $make, string $message): void
    {
        $error = $make();

        $this->assertInstanceOf(LogicException::class, $error);
        $this->assertNotInstanceOf(CrestThrowable::class, $error);
        $this->assertSame($message, $error->getMessage());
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
}
