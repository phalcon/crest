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
 * The name is not a stub name: for example, it is a path.
 */
final class NotAStubName extends Exception
{
    public function __construct(string $name)
    {
        parent::__construct(sprintf("'%s' is not a stub name", $name));
    }
}
