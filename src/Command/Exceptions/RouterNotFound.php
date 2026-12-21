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

namespace Crest\Command\Exceptions;

use function sprintf;

/**
 * The project has no router script: serve cannot start PHP.
 */
final class RouterNotFound extends Exception
{
    public function __construct(string $router)
    {
        parent::__construct(sprintf('%s was not found; serve uses the router script that crest new writes', $router));
    }
}
