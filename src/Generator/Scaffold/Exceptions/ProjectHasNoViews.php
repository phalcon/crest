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

namespace Crest\Generator\Scaffold\Exceptions;

/**
 * The project has no views: `'views' => false` in crest.php (#83).
 */
final class ProjectHasNoViews extends Exception
{
    public function __construct()
    {
        parent::__construct(
            "make:scaffold writes views, and this project has no views ('views' => false in crest.php)"
        );
    }
}
