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

namespace Crest\Command\Exceptions;

use function implode;
use function sprintf;

/**
 * The command does not support the flavor of the project.
 */
final class FlavorNotSupported extends Exception
{
    /**
     * @param list<string> $supported The flavors of the command.
     */
    public function __construct(string $command, string $flavor, array $supported)
    {
        parent::__construct(
            sprintf(
                "%s does not support the '%s' flavor of this project; it supports: %s",
                $command,
                $flavor,
                implode(', ', $supported)
            )
        );
    }
}
