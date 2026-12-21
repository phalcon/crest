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

namespace Crest\Project\Exceptions;

use function sprintf;

/**
 * No psr-4 entry of composer.json covers the folder of a path.
 */
final class FolderNotInPsr4Map extends Exception
{
    public function __construct(string $folder)
    {
        parent::__construct(sprintf("no psr-4 autoload entry covers '%s'", $folder));
    }
}
