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
 * The file with the stub lists does not have the correct form. The reason
 * names the part that is not correct.
 */
final class ListNotValid extends Exception
{
    public function __construct(string $file, string $reason)
    {
        parent::__construct(sprintf('stub lists in %s are not valid: %s', $file, $reason));
    }
}
