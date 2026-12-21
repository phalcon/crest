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

namespace Crest\Database\Exceptions;

use Crest\Contracts\Database\Exceptions\DatabaseThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the database component: the `db` service of a
 * project and the reads of the database.
 */
class Exception extends BaseException implements DatabaseThrowable
{
}
