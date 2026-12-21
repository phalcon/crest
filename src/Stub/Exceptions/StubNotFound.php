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

namespace Crest\Stub\Exceptions;

use function sprintf;

/**
 * No folder of the lookup has the stub.
 */
final class StubNotFound extends Exception
{
    public function __construct(string $flavor, string $name)
    {
        parent::__construct(sprintf("stub '%s/%s' not found", $flavor, $name));
    }
}
