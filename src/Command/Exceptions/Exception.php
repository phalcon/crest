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

namespace Crest\Command\Exceptions;

use Crest\Contracts\Command\Exceptions\CommandThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the commands: the checks of a command that come
 * before its work.
 */
class Exception extends BaseException implements CommandThrowable
{
}
