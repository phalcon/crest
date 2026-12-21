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

namespace Crest\Project;

/**
 * Loads a crest.php. The value is not checked: each reader checks the keys
 * that it reads.
 */
final class ConfigFile
{
    /**
     * The value that the file returns, as it is.
     */
    public static function load(string $file): mixed
    {
        return require $file;
    }
}
