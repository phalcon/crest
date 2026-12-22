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

use Crest\Console\Rules\Choices;

use function sprintf;

/**
 * crest has no skeleton for the flavor.
 */
final class FlavorWithoutSkeleton extends Exception
{
    /**
     * @param list<string> $flavors The flavors that have a skeleton
     */
    public function __construct(string $flavor, array $flavors)
    {
        parent::__construct(sprintf("unknown flavor '%s'; expected %s", $flavor, Choices::listed($flavors)));
    }
}
