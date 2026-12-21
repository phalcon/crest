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
 * A namespace is not a usable PHP namespace.
 */
final class NamespaceNotUsable extends Exception
{
    public function __construct(string $namespace)
    {
        parent::__construct(sprintf(
            "'%s' is not a usable namespace; expected something like 'App' or 'Acme\\Shop'",
            $namespace
        ));
    }
}
