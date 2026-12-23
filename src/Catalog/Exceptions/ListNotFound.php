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

namespace Crest\Catalog\Exceptions;

use function sprintf;

/**
 * The stubs folder has no file with the stub lists.
 */
final class ListNotFound extends Exception
{
    public function __construct(string $file)
    {
        parent::__construct(sprintf('stub lists not found: %s', $file));
    }
}
