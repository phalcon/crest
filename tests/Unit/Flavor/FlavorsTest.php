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

namespace Crest\Tests\Unit\Flavor;

use Crest\Contracts\Flavor\Facts;
use Crest\Contracts\Flavor\HasDataMapper;
use Crest\Contracts\Flavor\HasModels;
use Crest\Contracts\Flavor\HasViews;
use Crest\Contracts\Flavor\RegistersProviders;
use Crest\Contracts\Flavor\ServesHttp;
use Crest\Flavor\Adr;
use Crest\Flavor\Cli;
use Crest\Flavor\Flavor;
use Crest\Flavor\Flavors;
use Crest\Flavor\Micro;
use Crest\Flavor\Mvc;
use PHPUnit\Framework\TestCase;

use function array_values;
use function class_implements;

/**
 * Each flavor has one class with its facts. A flavor implements only the
 * contracts that are real for it.
 */
final class FlavorsTest extends TestCase
{
    /**
     * @return iterable<string, array{Flavor, list<class-string>}>
     */
    public static function contracts(): iterable
    {
        yield 'adr' => [Flavor::ADR, [HasDataMapper::class, RegistersProviders::class, ServesHttp::class]];
        yield 'cli' => [Flavor::CLI, [HasModels::class]];
        yield 'micro' => [Flavor::MICRO, [HasModels::class, ServesHttp::class]];
        yield 'mvc' => [Flavor::MVC, [HasModels::class, HasViews::class, ServesHttp::class]];
    }

    /**
     * @return iterable<string, array{Flavor, class-string<Facts>}>
     */
    public static function flavors(): iterable
    {
        yield 'adr' => [Flavor::ADR, Adr::class];
        yield 'cli' => [Flavor::CLI, Cli::class];
        yield 'micro' => [Flavor::MICRO, Micro::class];
        yield 'mvc' => [Flavor::MVC, Mvc::class];
    }

    /**
     * The default paths of each flavor, without the shared paths.
     *
     * @return iterable<string, array{Flavor, array<string, string>}>
     */
    public static function paths(): iterable
    {
        yield 'adr' => [
            Flavor::ADR,
            [
                'action'     => 'src/Action',
                'middleware' => 'src/Middleware',
                'provider'   => 'src/Provider',
                'repository' => 'src/Repository',
                'responder'  => 'src/Responder',
            ],
        ];
        yield 'cli' => [
            Flavor::CLI,
            [
                'model'    => 'src/Models',
                'provider' => 'src/Providers',
                'task'     => 'src/Tasks',
            ],
        ];
        yield 'micro' => [
            Flavor::MICRO,
            [
                'handler'    => 'src/Handlers',
                'middleware' => 'src/Middleware',
                'model'      => 'src/Models',
                'provider'   => 'src/Providers',
            ],
        ];
        yield 'mvc' => [
            Flavor::MVC,
            [
                'controller' => 'src/Controllers',
                'form'       => 'src/Forms',
                'model'      => 'src/Models',
                'module'     => 'src/Modules',
                'provider'   => 'src/Providers',
                'views'      => 'themes/default',
            ],
        ];
    }

    /**
     * @param array<string, string> $paths
     *
     * @dataProvider paths
     */
    public function testEachFlavorHasItsDefaultPaths(Flavor $flavor, array $paths): void
    {
        $this->assertSame($paths, Flavors::of($flavor)->paths('src'));
    }

    /**
     * @param list<class-string> $contracts
     *
     * @dataProvider contracts
     */
    public function testEachFlavorHasOnlyItsContracts(Flavor $flavor, array $contracts): void
    {
        $this->assertEqualsCanonicalizing(
            [Facts::class, ...$contracts],
            array_values(class_implements(Flavors::of($flavor)))
        );
    }

    /**
     * @param class-string<Facts> $class
     *
     * @dataProvider flavors
     */
    public function testOfGivesTheClassOfTheFlavor(Flavor $flavor, string $class): void
    {
        $this->assertInstanceOf($class, Flavors::of($flavor));
    }

    public function testTheDefaultFlavorIsMvc(): void
    {
        $this->assertSame(Flavor::MVC, Flavors::DEFAULT);
    }
}
