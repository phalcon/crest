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
 * A base is not valid PHP: the tokenizer cannot read it.
 */
final class BaseNotValidPhp extends Exception
{
    public function __construct(string $file, string $error, int $line)
    {
        parent::__construct(sprintf('%s is not valid PHP: %s on line %d', $file, $error, $line));
    }
}
