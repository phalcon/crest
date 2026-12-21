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

namespace Crest\Tests\Unit\Generator\Scaffold\Exceptions;

use Closure;
use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Crest\Contracts\Generator\Scaffold\Exceptions\ScaffoldThrowable;
use Crest\Generator\Scaffold\Exceptions\Exception;
use Crest\Generator\Scaffold\Exceptions\NoFormColumns;
use Crest\Generator\Scaffold\Exceptions\ProjectHasNoViews;
use Crest\Generator\Scaffold\Exceptions\PropertyGivesAModelMethod;
use Crest\Generator\Scaffold\Exceptions\TemplateEngineNotKnown;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * The errors of the scaffold component: each one has its own class, with
 * the text of 1.x.
 */
final class ErrorsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable, class-string, string}>
     */
    public static function errors(): iterable
    {
        yield 'no form columns' => [
            static fn (): Throwable => new NoFormColumns('sequences'),
            Exception::class,
            "table 'sequences' has no columns for a form",
        ];
        yield 'project has no views' => [
            static fn (): Throwable => new ProjectHasNoViews(),
            Exception::class,
            "make:scaffold writes views, and this project has no views ('views' => false in crest.php)",
        ];
        yield 'property gives a model method' => [
            static fn (): Throwable => new PropertyGivesAModelMethod('source', 'source', 'sources'),
            Exception::class,
            "column 'source' gives the property 'source', and Phalcon\\Mvc\\Model has a method with that name; "
            . 'give it another name with make:model sources --property=source=<name>',
        ];
        yield 'template engine not known' => [
            static fn (): Throwable => new TemplateEngineNotKnown('twig'),
            Exception::class,
            "unknown templateEngine 'twig' in crest.php; expected phtml or volt",
        ];
    }

    /**
     * @return iterable<string, array{Closure(): Throwable}>
     */
    public static function scaffoldErrors(): iterable
    {
        foreach (self::errors() as $name => [$make]) {
            yield $name => [$make];
        }
    }

    /**
     * @param Closure(): Throwable $make
     *
     * @dataProvider scaffoldErrors
     */
    public function testAScaffoldErrorIsAScaffoldThrowableAndNotAConsoleError(Closure $make): void
    {
        $error = $make();

        $this->assertInstanceOf(ScaffoldThrowable::class, $error);
        $this->assertNotInstanceOf(ConsoleThrowable::class, $error);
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
