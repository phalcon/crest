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

namespace Crest\Project\Exceptions;

use Crest\Contracts\Project\Exceptions\ProjectThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the project component: crest.php, composer.json,
 * the runtime and the front controller of a project.
 */
class Exception extends BaseException implements ProjectThrowable
{
}
