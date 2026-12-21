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
 * A class name is not a usable single class name.
 */
final class ClassNameNotUsable extends Exception
{
    public function __construct(string $name)
    {
        parent::__construct(sprintf("'%s' is not a usable class name; expected a single name like 'Album'", $name));
    }
}
