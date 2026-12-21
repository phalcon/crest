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

namespace Crest\Contracts\Flavor;

/**
 * The facts of one flavor. A fact that only some flavors have is a contract
 * of its own in this namespace: a flavor implements only the contracts that
 * are real for it.
 */
interface Facts
{
    /**
     * The default paths of the flavor, without the shared paths of crest.php.
     *
     * @param string $source The source folder of the project, relative to its
     *                       root
     *
     * @return array<string, string>
     */
    public function paths(string $source): array;
}
