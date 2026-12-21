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
 * The project has no autoloader: serve cannot start PHP.
 */
final class AutoloaderNotFound extends Exception
{
    public function __construct(string $autoloader)
    {
        parent::__construct(sprintf('%s was not found; run composer install first', $autoloader));
    }
}
