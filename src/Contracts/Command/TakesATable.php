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

namespace Crest\Contracts\Command;

/**
 * A command whose only argument, `table`, takes the name of a table of the
 * database. `guide` offers the tables for it.
 *
 * @internal For the console core and the tool that runs it.
 */
interface TakesATable
{
}
