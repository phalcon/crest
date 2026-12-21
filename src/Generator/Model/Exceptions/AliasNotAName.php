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
 * The alias of a RelationAlias attribute is not a valid name.
 */
final class AliasNotAName extends Exception
{
    public function __construct(string $file, int $line, string $alias)
    {
        parent::__construct(sprintf("%s, line %d: the alias '%s' is not a valid name", $file, $line, $alias));
    }
}
