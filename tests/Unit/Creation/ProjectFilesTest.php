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

use Crest\Creation\ProjectFiles;
use PHPUnit\Framework\TestCase;

final class ProjectFilesTest extends TestCase
{
    public function testTheFilesOfEveryFlavorHaveNoWebFile(): void
    {
        // The skeletons of the web flavors add them (ProjectFiles::WEB).
        $this->assertArrayNotHasKey('project-htrouter', ProjectFiles::FILES);
        $this->assertArrayNotHasKey('project-index', ProjectFiles::FILES);
    }
}
