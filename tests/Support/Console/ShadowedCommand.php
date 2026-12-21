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

namespace Crest\Tests\Support\Console;

use Crest\Console\Command\Command;
use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;

/**
 * A package contributes it under a name that the registry already has. Only
 * one test names it: that test checks that discovery does not load it.
 */
final class ShadowedCommand extends Command
{
    public function define(): Definition
    {
        return Definition::for('shadowed', 'A command that exists only for tests');
    }

    public function handle(Input $input, Output $output): int
    {
        return 0;
    }
}
