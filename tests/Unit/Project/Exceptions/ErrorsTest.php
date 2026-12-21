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

namespace Crest\Tests\Unit\Project\Exceptions;

use Closure;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\Project\Exceptions\ProjectThrowable;
use Crest\Project\Exceptions\BootFailed;
use Crest\Project\Exceptions\BootGaveNoContainer;
use Crest\Project\Exceptions\ClassNameNotUsable;
use Crest\Project\Exceptions\ConfigFileNotFound;
use Crest\Project\Exceptions\ConfigNotFound;
use Crest\Project\Exceptions\Exception;
use Crest\Project\Exceptions\FolderNotInPsr4Map;
use Crest\Project\Exceptions\FrontControllerNotFound;
use Crest\Project\Exceptions\FrontControllerNotNamed;
use Crest\Project\Exceptions\FrontControllerWithoutBoot;
use Crest\Project\Exceptions\NamespaceNotInPsr4Map;
use Crest\Project\Exceptions\NamespaceNotUsable;
use Crest\Project\Exceptions\NotAPort;
use Crest\Project\Exceptions\NoUsablePsr4Entry;
use Crest\Project\Exceptions\ReservedClassName;
use Crest\Project\Exceptions\RuntimeNotAnArray;
use Crest\Project\Exceptions\RuntimeServiceNotAName;
use Crest\Project\Exceptions\RuntimeWithoutType;
use Crest\Project\Exceptions\StepNotAList;
use Crest\Project\Exceptions\StepsNotAList;
use Crest\Project\Exceptions\TableGivesNoClass;
use Crest\Project\Exceptions\UnknownFlavor;
use Crest\Project\Exceptions\UnknownPath;
use Crest\Project\Exceptions\UnknownRuntime;
use Crest\Project\Exceptions\UnsupportedComposerPath;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

/**
 * Each error of the project component has its own class. Each one extends
 * the project base, so a catch of ProjectThrowable catches it. It is not a
 * console error.
 */
final class ErrorsTest extends TestCase
{
    /**
     * The test makes each error, not the provider: PHPUnit counts no
     * coverage in a data provider.
     *
     * @return iterable<string, array{Closure(): Throwable, class-string, string}>
     */
    public static function errors(): iterable
    {
        yield 'front controller not named' => [
            static fn (): Throwable => new FrontControllerNotNamed(),
            Exception::class,
            'this command needs the project container; name the front controller '
            . "in crest.php, e.g. 'bootstrap' => App\\Front\\ApiFront::class",
        ];
        yield 'front controller not found' => [
            static fn (): Throwable => new FrontControllerNotFound('App\\Front'),
            Exception::class,
            'front controller App\\Front was not found',
        ];
        yield 'front controller without boot' => [
            static fn (): Throwable => new FrontControllerWithoutBoot('App\\Front'),
            Exception::class,
            'App\\Front has no boot(); without one it cannot be started without also serving a request',
        ];
        yield 'boot failed' => [
            static fn (): Throwable => new BootFailed(new RuntimeException('no database')),
            Exception::class,
            'the project failed to boot: no database',
        ];
        yield 'boot gave no container' => [
            static fn (): Throwable => new BootGaveNoContainer('App\\Front'),
            Exception::class,
            'App\\Front::boot() did not return a container',
        ];
        yield 'config not found' => [
            static fn (): Throwable => new ConfigNotFound(),
            Exception::class,
            "no crest.php found; run 'crest init'",
        ];
        yield 'config file not found' => [
            static fn (): Throwable => new ConfigFileNotFound('/srv/missing.php'),
            Exception::class,
            '/srv/missing.php was not found',
        ];
        yield 'unknown flavor' => [
            static fn (): Throwable => new UnknownFlavor('nope'),
            Exception::class,
            "unknown flavor 'nope'",
        ];
        yield 'unknown path' => [
            static fn (): Throwable => new UnknownPath('views'),
            Exception::class,
            "unknown path 'views'",
        ];
        yield 'folder not in the psr-4 map' => [
            static fn (): Throwable => new FolderNotInPsr4Map('app/Handlers'),
            Exception::class,
            "no psr-4 autoload entry covers 'app/Handlers'",
        ];
        yield 'namespace not in the psr-4 map' => [
            static fn (): Throwable => new NamespaceNotInPsr4Map('Shop'),
            Exception::class,
            "'Shop' is not in the psr-4 map of composer.json",
        ];
        yield 'no psr-4 entry' => [
            static fn (): Throwable => new NoUsablePsr4Entry([]),
            Exception::class,
            'no usable psr-4 autoload entry found in composer.json; add one, e.g. "App\\\\": "app/", '
            . "run 'composer dump-autoload', then run 'crest init'",
        ];
        yield 'no psr-4 entry with a folder' => [
            static fn (): Throwable => new NoUsablePsr4Entry(['missing', 'lib']),
            Exception::class,
            'no usable psr-4 autoload entry found in composer.json; '
            . "these psr-4 directories do not exist: 'missing', 'lib'",
        ];
        yield 'runtime not an array' => [
            static fn (): Throwable => new RuntimeNotAnArray(),
            Exception::class,
            "'runtime' must be an array, e.g. ['type' => 'docker', 'service' => 'app']",
        ];
        yield 'runtime without type' => [
            static fn (): Throwable => new RuntimeWithoutType(),
            Exception::class,
            "'runtime' needs a 'type': host or docker",
        ];
        yield 'unknown runtime' => [
            static fn (): Throwable => new UnknownRuntime('podman'),
            Exception::class,
            "unknown runtime 'podman'; expected host or docker",
        ];
        yield 'runtime service not a name' => [
            static fn (): Throwable => new RuntimeServiceNotAName(),
            Exception::class,
            "'runtime' service in crest.php must be a service name, e.g. 'app'",
        ];
        yield 'steps not a list' => [
            static fn (): Throwable => new StepsNotAList(),
            Exception::class,
            "'new' in crest.php must be a list of commands, e.g. [['composer', 'install']]",
        ];
        yield 'step not a list' => [
            static fn (): Throwable => new StepNotAList(2),
            Exception::class,
            "'new' entry 2 in crest.php must be a list of strings, e.g. ['crest', 'up']",
        ];
        yield 'unsupported composer path' => [
            static fn (): Throwable => new UnsupportedComposerPath('vendor-dir', '~/vendor', 'COMPOSER_VENDOR_DIR'),
            Exception::class,
            "unsupported vendor-dir '~/vendor' in COMPOSER_VENDOR_DIR; use a relative or an absolute path",
        ];
        yield 'table gives no class' => [
            static fn (): Throwable => new TableGivesNoClass('123'),
            Exception::class,
            "'123' gives no usable class name; expected a table name like 'users' or 'user_profiles'",
        ];
        yield 'reserved class name' => [
            static fn (): Throwable => new ReservedClassName('lists', 'List'),
            Exception::class,
            "'lists' gives the class List, but PHP reserves that name",
        ];
        yield 'namespace not usable' => [
            static fn (): Throwable => new NamespaceNotUsable('1x'),
            Exception::class,
            "'1x' is not a usable namespace; expected something like 'App' or 'Acme\\Shop'",
        ];
        yield 'class name not usable' => [
            static fn (): Throwable => new ClassNameNotUsable('my-album'),
            Exception::class,
            "'my-album' is not a usable class name; expected a single name like 'Album'",
        ];
        yield 'not a port' => [
            static fn (): Throwable => new NotAPort('abc', ' (APP_PORT in the environment)'),
            Exception::class,
            "'abc' is not a port (APP_PORT in the environment); expected an integer from 1 to 65535",
        ];
    }

    /**
     * The errors of errors(), with no parent and no text.
     *
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function projectErrors(): iterable
    {
        foreach (self::errors() as $name => [$make]) {
            yield $name => [$make];
        }
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider projectErrors
     */
    public function testAProjectErrorIsAProjectThrowableAndNotAConsoleError(Closure $make): void
    {
        $error = $make();

        $this->assertInstanceOf(ProjectThrowable::class, $error);
        $this->assertNotInstanceOf(ConsoleThrowable::class, $error);
    }

    public function testBootFailedKeepsThePreviousError(): void
    {
        $previous = new RuntimeException('no database');
        $error    = new BootFailed($previous);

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
}
