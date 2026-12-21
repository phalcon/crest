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

use function sprintf;

/**
 * The flavor of crest.php is not a flavor of crest.
 */
final class UnknownFlavor extends Exception
{
    public function __construct(string $flavor)
    {
        parent::__construct(sprintf("unknown flavor '%s'", $flavor));
    }
}
