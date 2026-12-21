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

namespace Crest\Tests\Unit\Creation\Exceptions;

use Closure;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\Creation\Exceptions\CreationThrowable;
use Crest\Contracts\CrestThrowable;
use Crest\Creation\Exceptions\ConfigExists;
use Crest\Creation\Exceptions\DbServiceExists;
use Crest\Creation\Exceptions\Exception;
use Crest\Creation\Exceptions\FlavorHasNoViews;
use Crest\Creation\Exceptions\FlavorWithoutSkeleton;
use Crest\Creation\Exceptions\FolderNamespaceNotUsable;
use Crest\Creation\Exceptions\FolderNotRelative;
use Crest\Creation\Exceptions\FolderOutsidePsr4;
use Crest\Creation\Exceptions\NoComposerProject;
use Crest\Creation\Exceptions\NoDatabaseToAdd;
use Crest\Creation\Exceptions\NotAPhpVersion;
use Crest\Creation\Exceptions\NotAProjectName;
use Crest\Creation\Exceptions\PhalconNotChecked;
use Crest\Creation\Exceptions\PhpTooOld;
use Crest\Creation\Exceptions\ServiceNameTaken;
use Crest\Creation\Exceptions\ServiceNotAName;
use Crest\Creation\Exceptions\StepsNotRead;
use Crest\Creation\Exceptions\StubFlavorChanged;
use Crest\Creation\Exceptions\TargetNotADirectory;
use Crest\Creation\Exceptions\TargetNotEmpty;
use Crest\Creation\Exceptions\UnknownDatabase;
use Crest\Creation\Exceptions\UnknownTemplateEngine;
use LogicException;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Each error of the creation component has its own class. Each one extends
 * the creation base, so a catch of CreationThrowable catches it. It is not a
 * console error. An error in the code of a command extends LogicException.
 */
final class ErrorsTest extends TestCase
{
    /**
     * The errors of errors(), with no parent and no text.
     *
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function creationErrors(): iterable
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
        yield 'folder not relative' => [
            static fn (): Throwable => new FolderNotRelative('/var/views', 'resources/views'),
            Exception::class,
            "'/var/views' must be a relative folder in the project, e.g. 'resources/views'",
        ];
        yield 'folder outside psr-4' => [
            static fn (): Throwable => new FolderOutsidePsr4('lib/Controllers', 'src/Controllers'),
            Exception::class,
            "'lib/Controllers' must be a relative folder in a psr-4 folder of composer.json, e.g. 'src/Controllers'",
        ];
        yield 'folder namespace not usable' => [
            static fn (): Throwable => new FolderNamespaceNotUsable(
                'src/my-controllers',
                'App\my-controllers',
                'src/Controllers'
            ),
            Exception::class,
            "'src/my-controllers' gives the namespace 'App\my-controllers', which is not usable; "
            . "use folder names that are PHP names, e.g. 'src/Controllers'",
        ];
        yield 'service not a name' => [
            static fn (): Throwable => new ServiceNotAName('-'),
            Exception::class,
            "'-' is not a usable service name",
        ];
        yield 'unknown database' => [
            static fn (): Throwable => new UnknownDatabase('oracle'),
            Exception::class,
            "unknown database 'oracle'; expected none, mariadb, mysql, pgsql or sqlite",
        ];
        yield 'service name taken' => [
            static fn (): Throwable => new ServiceNameTaken(),
            Exception::class,
            "the service 'database' is the name of the database service; choose another service name",
        ];
        yield 'no database to add' => [
            static fn (): Throwable => new NoDatabaseToAdd(),
            Exception::class,
            'no database to add; choose mariadb, mysql, pgsql or sqlite',
        ];
        yield 'db service exists' => [
            static fn (): Throwable => new DbServiceExists(),
            Exception::class,
            "the project container has a 'db' service already; make:database adds no DbProvider",
        ];
        yield 'flavor has no views' => [
            static fn (): Throwable => new FlavorHasNoViews('adr'),
            Exception::class,
            "the 'adr' flavor has no views; remove --template-engine",
        ];
        yield 'unknown template engine' => [
            static fn (): Throwable => new UnknownTemplateEngine('twig', ['phtml', 'volt', 'none']),
            Exception::class,
            "unknown template engine 'twig'; expected phtml or volt or none",
        ];
        yield 'flavor without skeleton' => [
            static fn (): Throwable => new FlavorWithoutSkeleton('cli', ['mvc', 'adr']),
            Exception::class,
            "unknown flavor 'cli'; expected mvc or adr",
        ];
        yield 'not a project name' => [
            static fn (): Throwable => new NotAProjectName('../elsewhere'),
            Exception::class,
            "'../elsewhere' is not a usable project name; expected letters, digits, '-' and '_', "
            . 'starting with a letter or digit',
        ];
        yield 'not a php version' => [
            static fn (): Throwable => new NotAPhpVersion('8'),
            Exception::class,
            "'8' is not a PHP version; expected major.minor, e.g. 8.4",
        ];
        yield 'php too old' => [
            static fn (): Throwable => new PhpTooOld('8.1'),
            Exception::class,
            'PHP 8.1 is too old; crest needs 8.2 or later',
        ];
        yield 'target not a directory' => [
            static fn (): Throwable => new TargetNotADirectory('/srv/my-app'),
            Exception::class,
            '/srv/my-app exists and is not a directory',
        ];
        yield 'target not empty' => [
            static fn (): Throwable => new TargetNotEmpty('/srv/my-app'),
            Exception::class,
            '/srv/my-app exists and is not empty; pass --force to write into it',
        ];
        yield 'stub flavor changed' => [
            static fn (): Throwable => new StubFlavorChanged('adr', 'mvc'),
            Exception::class,
            "the flavor is 'adr', not 'mvc'; keep 'flavor' => '{{ flavor }}' in the stub",
        ];
        yield 'steps not read' => [
            static fn (): Throwable => new StepsNotRead(
                'my-app',
                'crest.php',
                "the 'new' key must be a list",
                '/srv/.crest/stubs/project-config.stub'
            ),
            Exception::class,
            "my-app/crest.php: the 'new' key must be a list; the files in my-app/ stay; "
            . 'fix /srv/.crest/stubs/project-config.stub and run new again with --force',
        ];
        yield 'config exists' => [
            static fn (): Throwable => new ConfigExists('/srv/shop'),
            Exception::class,
            '/srv/shop/crest.php exists; pass --force to overwrite',
        ];
        yield 'no composer project' => [
            static fn (): Throwable => new NoComposerProject(),
            Exception::class,
            'no composer.json found; crest init needs a composer project',
        ];
    }

    /**
     * An error in the code of a command.
     *
     * @return iterable<string, array{Closure(): Throwable, string}>
     */
    public static function programmingErrors(): iterable
    {
        yield 'phalcon not checked' => [
            static fn (): Throwable => new PhalconNotChecked('v7'),
            "phalcon 'v7' was not checked; new runs through the kernel",
        ];
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider creationErrors
     */
    public function testACreationErrorIsACreationThrowableAndNotAConsoleError(Closure $make): void
    {
        $error = $make();

        $this->assertInstanceOf(CreationThrowable::class, $error);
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
