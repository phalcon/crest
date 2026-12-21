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

namespace Crest\Generator\Model\Exceptions;

use Crest\Contracts\Generator\Model\Exceptions\ModelThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the model component: the names, the base
 * files, the relations and the tables of make:model.
 */
class Exception extends BaseException implements ModelThrowable
{
}
