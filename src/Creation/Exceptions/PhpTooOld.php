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

use Crest\Creation\ProjectQuestions;

use function sprintf;

/**
 * The PHP version of `crest new` is older than crest needs.
 */
final class PhpTooOld extends Exception
{
    public function __construct(string $version)
    {
        parent::__construct(
            sprintf('PHP %s is too old; crest needs %s or later', $version, ProjectQuestions::PHP_FLOOR)
        );
    }
}
