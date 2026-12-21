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

namespace Crest\Generator\Action\Exceptions;

use Crest\Contracts\Generator\Action\Exceptions\ActionThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the action component: the route of an action
 * and the router that reads it.
 */
class Exception extends BaseException implements ActionThrowable
{
}
