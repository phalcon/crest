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
 * The `type` of the `runtime` key is not host or docker.
 */
final class UnknownRuntime extends Exception
{
    public function __construct(string $type)
    {
        parent::__construct(sprintf("unknown runtime '%s'; expected host or docker", $type));
    }
}
