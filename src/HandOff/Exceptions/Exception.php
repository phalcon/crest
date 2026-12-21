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

namespace Crest\HandOff\Exceptions;

use Crest\Contracts\HandOff\Exceptions\HandOffThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the hand-off: the project cannot get the call.
 */
class Exception extends BaseException implements HandOffThrowable
{
}
