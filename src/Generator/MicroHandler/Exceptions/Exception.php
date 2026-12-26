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

namespace Crest\Generator\MicroHandler\Exceptions;

use Crest\Contracts\Generator\MicroHandler\Exceptions\MicroHandlerThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the Micro handler component: the name of a
 * handler.
 */
class Exception extends BaseException implements MicroHandlerThrowable
{
}
