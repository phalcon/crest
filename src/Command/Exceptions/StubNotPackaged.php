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

use function sprintf;

/**
 * crest has no stub with this name for the flavor.
 */
final class StubNotPackaged extends Exception
{
    /**
     * @param string $hint Empty, or the flavor that has the stub.
     */
    public function __construct(string $flavor, string $name, string $hint)
    {
        parent::__construct(sprintf("stub '%s/%s' is not packaged%s", $flavor, $name, $hint));
    }
}
