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

use Crest\Creation\AdrSkeleton;
use Crest\Creation\CliSkeleton;
use Crest\Creation\Exceptions\FlavorWithoutSkeleton;
use Crest\Creation\MvcSkeleton;
use Crest\Creation\Skeletons;
use PHPUnit\Framework\TestCase;

final class SkeletonsTest extends TestCase
{
    public function testAdrHasASkeleton(): void
    {
        $this->assertInstanceOf(AdrSkeleton::class, Skeletons::for('adr'));
    }

    public function testAFlavorInCapitalsIsUnknown(): void
    {
        // The rules of the command give the value as the list spells it.
        $this->expectException(FlavorWithoutSkeleton::class);
        $this->expectExceptionMessage("unknown flavor 'ADR'; expected mvc or adr or cli");

        Skeletons::for('ADR');
    }

    public function testAnUnknownFlavorIsRefused(): void
    {
        $this->expectException(FlavorWithoutSkeleton::class);
        $this->expectExceptionMessage("unknown flavor 'api'; expected mvc or adr or cli");

        Skeletons::for('api');
    }

    public function testCliHasASkeleton(): void
    {
        $this->assertInstanceOf(CliSkeleton::class, Skeletons::for('cli'));
    }

    public function testMvcHasASkeleton(): void
    {
        $this->assertInstanceOf(MvcSkeleton::class, Skeletons::for('mvc'));
    }

    public function testTheFlavorsAreListed(): void
    {
        $this->assertSame(['mvc', 'adr', 'cli'], Skeletons::flavors());
    }
}
