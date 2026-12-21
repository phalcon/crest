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
 * The CLI flavor: crest.php can name it, and it has only the shared paths.
 * It gets its paths and contracts when its generators land (#12). Defaults
 * that no command reads would show in config:show as locations that mean
 * nothing.
 */
final class Cli implements Facts
{
    public function paths(string $source): array
    {
        return [];
    }
}
