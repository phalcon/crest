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

namespace Crest\Creation\Exceptions;

/**
 * `crest init` finds no composer.json.
 */
final class NoComposerProject extends Exception
{
    public function __construct()
    {
        parent::__construct('no composer.json found; crest init needs a composer project');
    }
}
