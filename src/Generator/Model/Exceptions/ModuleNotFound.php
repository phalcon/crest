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

use Crest\Generator\Model\ModuleLocation;

use function sprintf;

/**
 * The module of --module has no module file.
 */
final class ModuleNotFound extends Exception
{
    public function __construct(string $key, string $path, string $name)
    {
        parent::__construct(sprintf(
            "module '%s' was not found: no %s.php in %s; run crest make:module %s first",
            $key,
            ModuleLocation::NAME,
            $path,
            $name
        ));
    }
}
