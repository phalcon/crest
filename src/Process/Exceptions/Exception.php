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

namespace Crest\Process\Exceptions;

use Crest\Contracts\Process\Exceptions\ProcessThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the process component: a program that crest
 * cannot run.
 */
class Exception extends BaseException implements ProcessThrowable
{
}
