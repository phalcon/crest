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

use function sprintf;

/**
 * A folder of classes must be a relative folder in a psr-4 folder of
 * composer.json.
 */
final class FolderOutsidePsr4 extends Exception
{
    public function __construct(string $answer, string $default)
    {
        parent::__construct(
            sprintf(
                "'%s' must be a relative folder in a psr-4 folder of composer.json, e.g. '%s'",
                $answer,
                $default
            )
        );
    }
}
