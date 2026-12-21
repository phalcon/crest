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

namespace Crest\Contracts\Flavor;

/**
 * The front controller of the flavor registers the providers in
 * registerProviders(). The front controller of a project can declare it:
 * then crest shows only the line to add (#81).
 */
interface RegistersProviders
{
}
