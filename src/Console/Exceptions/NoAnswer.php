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
 * The input ends before the user gives an answer.
 */
final class NoAnswer extends Exception
{
    public function __construct()
    {
        parent::__construct('no answer; input ended');
    }
}
