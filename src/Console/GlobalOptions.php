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

namespace Crest\Console;

use Crest\Console\Parsing\Definition;

/**
 * The options that each command gets for free, and the flags that print the
 * version. The kernel merges them into each command. A caller that passes a
 * call to another process reads the options that hold host paths.
 *
 * @internal Only the tool itself uses it. A command does not.
 */
final class GlobalOptions
{
    /**
     * The flags that print the version.
     */
    public const VERSION = ['--version', '-V'];

    /**
     * The description of the version flags in a reference of the options.
     */
    public const VERSION_DESCRIPTION = 'Show the version';

    /**
     * The options every command gets for free.
     */
    public static function globals(): Definition
    {
        return self::paths()
            ->option('trace', 'Show the full exception trace')
            ->option('help|h', 'Show this help')
            ->option('quiet|q', 'Suppress non-essential output')
            ->option('no-interaction|n', 'Ask no questions; use the default answers');
    }

    /**
     * The global options that hold host paths. A caller that passes a call
     * to another process reads them with Binder::extract().
     */
    public static function paths(): Definition
    {
        return Definition::for('')
            ->option('config=s', 'Path to the project configuration file')
            ->option('directory=s', 'Directory to use instead of the working directory');
    }
}
