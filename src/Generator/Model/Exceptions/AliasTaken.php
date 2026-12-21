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
 * The alias of a RelationAlias attribute has the name of a property or a
 * getter of the model.
 */
final class AliasTaken extends Exception
{
    public function __construct(string $file, int $line, string $alias, string $key, string $clash)
    {
        parent::__construct(sprintf(
            "%s, line %d: the alias %s of '%s' has the name of %s; change it",
            $file,
            $line,
            $alias,
            $key,
            $clash
        ));
    }
}
