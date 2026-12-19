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
use Crest\Console\Rules\Needs;
use Crest\Console\Rules\Rules;

/**
 * A command whose rule names an option that the command does not declare.
 */
final class BadlyRuledCommand extends Command
{
    public function define(): Definition
    {
        return Definition::for('badly-ruled', 'A command with a wrong rule')
            ->option('a', 'Flag a');
    }

    public function handle(Input $input, Output $output): int
    {
        return 0;
    }

    public function rules(): Rules
    {
        return new Rules(new Needs('x', 'a'));
    }
}
