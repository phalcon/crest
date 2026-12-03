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
 * A command with notes at the end of its help.
 */
final class NotedCommand extends Command
{
    public function define(): Definition
    {
        return Definition::for('noted', 'A command with notes');
    }

    public function handle(Input $input, Output $output): int
    {
        return 0;
    }

    /**
     * @return list<string>
     */
    public function notes(): array
    {
        return ['Note one', 'Note two'];
    }
}
