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
 * Two RelationAlias attributes of a base have one alias.
 */
final class AliasTwice extends Exception
{
    public function __construct(string $file, int $first, int $second, string $alias)
    {
        parent::__construct(sprintf(
            '%s, lines %d and %d: two attributes have the alias %s; change one of them',
            $file,
            $first,
            $second,
            $alias
        ));
    }
}
