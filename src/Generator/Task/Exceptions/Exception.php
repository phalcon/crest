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

namespace Crest\Generator\Task\Exceptions;

use Crest\Contracts\Generator\Task\Exceptions\TaskThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the task component: the name of a task.
 */
class Exception extends BaseException implements TaskThrowable
{
}
