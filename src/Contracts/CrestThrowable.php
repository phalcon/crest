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

namespace Crest\Contracts;

use Throwable;

/**
 * The parent of the throwable interfaces of the crest components. The console
 * has its own interfaces, so that it uses no class of crest.
 */
interface CrestThrowable extends Throwable
{
}
