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

use Crest\Project\ProjectLocator;

use function sprintf;

/**
 * The project of `crest init` has a crest.php, and --force is not given.
 */
final class ConfigExists extends Exception
{
    public function __construct(string $root)
    {
        parent::__construct(sprintf('%s/%s exists; pass --force to overwrite', $root, ProjectLocator::FILENAME));
    }
}
