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

/**
 * The `service` of the `runtime` key is not a service name.
 */
final class RuntimeServiceNotAName extends Exception
{
    public function __construct()
    {
        parent::__construct("'runtime' service in crest.php must be a service name, e.g. 'app'");
    }
}
