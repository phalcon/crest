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

namespace Crest\Flavor;

use Crest\Contracts\Flavor\Facts;

/**
 * The registry of the flavors: the class with the facts of each flavor.
 */
final class Flavors
{
    /**
     * The flavor of a crest.php with no flavor key, and of `crest new` with
     * no --flavor.
     */
    public const DEFAULT = Flavor::MVC;

    /**
     * A match, not a map: a new case of Flavor fails here until it has its
     * class.
     */
    public static function of(Flavor $flavor): Facts
    {
        return match ($flavor) {
            Flavor::ADR   => new Adr(),
            Flavor::CLI   => new Cli(),
            Flavor::MICRO => new Micro(),
            Flavor::MVC   => new Mvc(),
        };
    }
}
