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

namespace Crest\Tests\Unit\Identity;

use Crest\Identity\Tool;
use PHPUnit\Framework\TestCase;

/**
 * The identity of the tool. The values do not change.
 */
final class ToolTest extends TestCase
{
    public function testTheToolHasItsNameKeyAndPackage(): void
    {
        $this->assertSame('crest', Tool::NAME);
        $this->assertSame('crest', Tool::KEY);
        $this->assertSame('phalcon/crest', Tool::PACKAGE);
    }
}
