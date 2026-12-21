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

namespace Crest\Project\Exceptions;

/**
 * There is no crest.php in the folder or in a folder above it.
 */
final class ConfigNotFound extends Exception
{
    public function __construct()
    {
        parent::__construct("no crest.php found; run 'crest init'");
    }
}
