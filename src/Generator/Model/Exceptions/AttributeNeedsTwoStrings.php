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
 * An attribute of a base does not have two plain strings. The message
 * says what a plain string is.
 */
final class AttributeNeedsTwoStrings extends Exception
{
    public function __construct(string $file, int $line, string $kind, string $first, string $second)
    {
        parent::__construct(sprintf(
            '%s, line %d: a %s attribute needs two plain strings '
            . '(single quotes, or double quotes with no backslash), the %s and the %s',
            $file,
            $line,
            $kind,
            $first,
            $second
        ));
    }
}
