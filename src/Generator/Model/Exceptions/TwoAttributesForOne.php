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

namespace Crest\Generator\Model\Exceptions;

use function sprintf;

/**
 * A base has two attributes of one kind for one column or one key.
 */
final class TwoAttributesForOne extends Exception
{
    public function __construct(string $file, int $line, string $kind, string $first)
    {
        parent::__construct(sprintf("%s, line %d: two %s attributes for '%s'", $file, $line, $kind, $first));
    }
}
