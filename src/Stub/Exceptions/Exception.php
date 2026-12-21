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

namespace Crest\Stub\Exceptions;

use Crest\Contracts\Stub\Exceptions\StubThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the stub component: a stub that crest cannot
 * find or render, or a file that crest cannot write.
 */
class Exception extends BaseException implements StubThrowable
{
}
