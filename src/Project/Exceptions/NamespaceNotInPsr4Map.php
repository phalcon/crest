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
 * No psr-4 prefix of composer.json covers the namespace.
 */
final class NamespaceNotInPsr4Map extends Exception
{
    public function __construct(string $namespace)
    {
        parent::__construct(sprintf("'%s' is not in the psr-4 map of composer.json", $namespace));
    }
}
