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

namespace Crest\Tests\Unit\Project;

use Crest\Project\ProjectSelector;
use PHPUnit\Framework\TestCase;

final class ProjectSelectorTest extends TestCase
{
    public function testTheSelectorKeepsTheDirectoryAndTheConfigFile(): void
    {
        $selector = new ProjectSelector('project', 'project/crest.php');
        $empty    = new ProjectSelector();

        $this->assertSame('project', $selector->directory);
        $this->assertSame('project/crest.php', $selector->configFile);
        $this->assertNull($empty->directory);
        $this->assertNull($empty->configFile);
    }
}
