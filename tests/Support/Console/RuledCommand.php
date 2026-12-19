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
use Crest\Console\Rules\Choices;
use Crest\Console\Rules\Excludes;
use Crest\Console\Rules\Rules;

/**
 * A command with rules: a list of values for --mode, and two flags that
 * exclude each other.
 */
final class RuledCommand extends Command
{
    public function define(): Definition
    {
        return Definition::for('ruled', 'A command with rules')
            ->option('mode=s', 'The mode')
            ->option('a', 'Flag a')
            ->option('b', 'Flag b');
    }

    public function handle(Input $input, Output $output): int
    {
        $output->line($input->optionString('mode'));

        return 0;
    }

    /**
     * @return list<string>
     */
    public function notes(): array
    {
        return ['Note: the modes are a demo.'];
    }

    public function rules(): Rules
    {
        return new Rules(Choices::option('mode', ['fast', 'slow']), new Excludes('a', 'b'));
    }
}
