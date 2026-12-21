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
 * A folder of classes gives a namespace that PHP cannot use.
 */
final class FolderNamespaceNotUsable extends Exception
{
    public function __construct(string $answer, string $namespace, string $default)
    {
        parent::__construct(
            sprintf(
                "'%s' gives the namespace '%s', which is not usable; "
                . "use folder names that are PHP names, e.g. '%s'",
                $answer,
                $namespace,
                $default
            )
        );
    }
}
