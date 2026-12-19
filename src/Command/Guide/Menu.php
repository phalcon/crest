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

namespace Crest\Command\Guide;

use Crest\Command\ProjectCommand;
use Crest\Console\Registry;
use Crest\Project\Flavor;

use function array_diff_key;
use function array_flip;

/**
 * The menu of `crest guide` in a project: the commands that `crest list`
 * shows for the flavor, with their descriptions, in the same order, without
 * the commands that are not a task in a project.
 */
final class Menu
{
    /**
     * Not in the menu: `new` and `init` make a project, and a project exists
     * already; `about`, `guide` and `list` only show information.
     */
    public const SKIP = ['about', 'guide', 'init', 'list', 'new'];

    /**
     * @return array<string, string> Command name => description.
     */
    public static function entries(Registry $registry, Flavor $flavor): array
    {
        return array_diff_key($registry->descriptions(ProjectCommand::shownIn($flavor)), array_flip(self::SKIP));
    }
}
