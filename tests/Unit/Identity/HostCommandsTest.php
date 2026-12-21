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

use Crest\Identity\HostCommands;
use PHPUnit\Framework\TestCase;

/**
 * The lists of the hand-off protocol. A change of a value is a change of the
 * protocol.
 */
final class HostCommandsTest extends TestCase
{
    public function testTheHostCommandsAreTheComposeCommandsAndTheWriters(): void
    {
        $this->assertSame(['down', 'install', 'up'], HostCommands::COMPOSE);
        $this->assertSame(['down', 'install', 'up', 'init', 'new'], HostCommands::HOST);
        $this->assertSame(['serve', 'server'], HostCommands::ON_HOST);
    }
}
