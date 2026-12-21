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
 * The name of --module is not a usable module name.
 */
final class ModuleNameNotUsable extends Exception
{
    public function __construct(string $name)
    {
        parent::__construct(sprintf("'%s' is not a usable module name; expected a single name like 'admin'", $name));
    }
}
