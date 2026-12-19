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

namespace Crest\Console\Command;

use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Console\Rules\Rules;

/**
 * Every command is constructed with no arguments and resolves whatever it
 * needs inside handle(). That keeps the kernel free of any knowledge about
 * project config, flavors or generators.
 *
 * A package that adds commands extends this class. The kernel makes each
 * command with `new $class()`, so a constructor must work without arguments.
 *
 * @api
 */
abstract class Command
{
    abstract public function define(): Definition;

    abstract public function handle(Input $input, Output $output): int;

    /**
     * Lines that the tool adds at the end of the help of this command. A
     * command without notes gives none.
     *
     * @return list<string>
     */
    public function notes(): array
    {
        return [];
    }

    /**
     * The rules between the arguments and the options of this command. The
     * kernel checks them before handle(), and the help shows them. A command
     * without rules gives an empty set.
     *
     * @internal For the console core and the tool that runs it. A command
     *           only declares its schema.
     */
    public function rules(): Rules
    {
        return new Rules();
    }
}
