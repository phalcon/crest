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

use Crest\Creation\ProjectName;

use function sprintf;

/**
 * The name of `crest new` is not a project name (ProjectName::PATTERN).
 */
final class NotAProjectName extends Exception
{
    public function __construct(string $name)
    {
        parent::__construct(sprintf(ProjectName::ERROR, $name));
    }
}
