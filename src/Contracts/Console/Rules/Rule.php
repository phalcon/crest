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

namespace Crest\Contracts\Console\Rules;

use Crest\Console\Exceptions\Exception;
use Crest\Console\Parsing\Bound;

/**
 * One rule between the arguments and the options of a command. The kernel
 * checks it before the command starts.
 *
 * @internal For the console core and the tool that runs it.
 */
interface Rule
{
    /**
     * The names of the arguments that the rule reads.
     *
     * @return list<string>
     */
    public function arguments(): array;

    /**
     * Stops with the text of the rule when the bound values break it.
     *
     * @throws Exception
     */
    public function check(Bound $bound): void;

    /**
     * The line that the help shows for the rule.
     */
    public function line(): string;

    /**
     * The long names of the options that the rule reads.
     *
     * @return list<string>
     */
    public function options(): array;
}
