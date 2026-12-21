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
 * The PHP version of `crest new` is not major.minor.
 */
final class NotAPhpVersion extends Exception
{
    public function __construct(string $version)
    {
        parent::__construct(sprintf("'%s' is not a PHP version; expected major.minor, e.g. 8.4", $version));
    }
}
