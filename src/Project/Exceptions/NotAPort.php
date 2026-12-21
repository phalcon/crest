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

use Crest\Project\Port;

use function sprintf;

/**
 * The value is not a port: it must have digits only, from 1 to Port::MAX.
 */
final class NotAPort extends Exception
{
    /**
     * @param string $source Where the value came from. Empty for --port.
     */
    public function __construct(string $value, string $source)
    {
        parent::__construct(
            sprintf("'%s' is not a port%s; expected an integer from 1 to %d", $value, $source, Port::MAX)
        );
    }
}
