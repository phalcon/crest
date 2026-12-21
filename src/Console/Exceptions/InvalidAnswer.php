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

namespace Crest\Console\Exceptions;

/**
 * An answer, or the default answer, fails the check of a question.
 */
final class InvalidAnswer extends Exception
{
    public function __construct(string $error)
    {
        parent::__construct($error);
    }
}
