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
 * The crest.php that --config names is not a file.
 */
final class ConfigFileNotFound extends Exception
{
    public function __construct(string $file)
    {
        parent::__construct(sprintf('%s was not found', $file));
    }
}
