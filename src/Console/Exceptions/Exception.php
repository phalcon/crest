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

use Crest\Contracts\Console\Exceptions\ConsoleThrowable;
use Exception as BaseException;

/**
 * The exception type the kernel catches from the application cluster and
 * renders as a clean stderr line. The parsing cluster has its own; see
 * Crest\Console\Parsing\Exceptions\Exception.
 *
 * A command throws it to stop with one error line.
 *
 * @api
 */
class Exception extends BaseException implements ConsoleThrowable
{
}
