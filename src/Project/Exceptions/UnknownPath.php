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
 * A command asks for a path that crest.php does not have.
 */
final class UnknownPath extends Exception
{
    public function __construct(string $key)
    {
        parent::__construct(sprintf("unknown path '%s'", $key));
    }
}
