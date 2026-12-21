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

namespace Crest\Generator\Model\Exceptions;

use function sprintf;

/**
 * Two folders of the modules path give one module: the names are not
 * case-sensitive.
 */
final class ModuleFolderTwice extends Exception
{
    public function __construct(string $key, string $modules, string $first, string $second)
    {
        parent::__construct(sprintf(
            "two folders give the module '%s': %s/%s and %s/%s",
            $key,
            $modules,
            $first,
            $modules,
            $second
        ));
    }
}
