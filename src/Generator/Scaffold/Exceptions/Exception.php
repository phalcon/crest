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

namespace Crest\Generator\Scaffold\Exceptions;

use Crest\Contracts\Generator\Scaffold\Exceptions\ScaffoldThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the scaffold component: the checks that come
 * before the first write of make:scaffold.
 */
class Exception extends BaseException implements ScaffoldThrowable
{
}
