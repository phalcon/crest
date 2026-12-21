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
 * The vendor-dir or the bin-dir of composer.json, or of its variable, is not
 * a relative or an absolute path.
 */
final class UnsupportedComposerPath extends Exception
{
    /**
     * @param string $key    vendor-dir or bin-dir
     * @param string $value  The value as it is
     * @param string $source composer.json, or the name of the variable
     */
    public function __construct(string $key, string $value, string $source)
    {
        parent::__construct(
            sprintf("unsupported %s '%s' in %s; use a relative or an absolute path", $key, $value, $source)
        );
    }
}
