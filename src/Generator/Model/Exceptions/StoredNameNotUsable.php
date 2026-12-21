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
 * A PropertyName attribute of a base gives a name that crest cannot use.
 * The reason is the end of the message.
 */
final class StoredNameNotUsable extends Exception
{
    public function __construct(string $file, int $line, string $name, string $reason)
    {
        parent::__construct(sprintf("%s, line %d: the property name '%s' %s; change it", $file, $line, $name, $reason));
    }
}
