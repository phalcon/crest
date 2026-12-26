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

namespace Crest\Creation;

use Crest\Contracts\Creation\Skeleton;
use Crest\Creation\Exceptions\FlavorWithoutSkeleton;

use function array_keys;

/**
 * The flavors that `new` can create, each with its skeleton. `new` and
 * `stub:publish` (for a project stub) check a flavor here.
 */
final class Skeletons
{
    /**
     * Flavor => the skeleton of its projects. The keys are the values of
     * Flavor. mvc is first: it is the default, and it wins a tie in `init`.
     */
    private const SKELETONS = [
        'mvc'   => MvcSkeleton::class,
        'adr'   => AdrSkeleton::class,
        'cli'   => CliSkeleton::class,
        'micro' => MicroSkeleton::class,
    ];

    /**
     * @return non-empty-list<string>
     */
    public static function flavors(): array
    {
        return array_keys(self::SKELETONS);
    }

    /**
     * The skeleton of the flavor. The rules of the command give the value as
     * the list spells it.
     */
    public static function for(string $flavor): Skeleton
    {
        if (false === isset(self::SKELETONS[$flavor])) {
            throw new FlavorWithoutSkeleton($flavor, self::flavors());
        }

        $class = self::SKELETONS[$flavor];

        return new $class();
    }
}
