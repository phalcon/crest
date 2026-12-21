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

namespace Crest\Creation\Exceptions;

use Crest\Contracts\Creation\Exceptions\CreationThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the creation component: the questions, the
 * files and the database of `new`, `init` and make:database.
 */
class Exception extends BaseException implements CreationThrowable
{
}
