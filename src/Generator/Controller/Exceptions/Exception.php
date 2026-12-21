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

namespace Crest\Generator\Controller\Exceptions;

use Crest\Contracts\Generator\Controller\Exceptions\ControllerThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the controller component: the name and the
 * route of a controller.
 */
class Exception extends BaseException implements ControllerThrowable
{
}
