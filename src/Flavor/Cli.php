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
use Crest\Contracts\Flavor\HasModels;

/**
 * The CLI flavor: tasks of a Phalcon CLI application, with models and
 * providers as in MVC (#12).
 */
final class Cli implements Facts, HasModels
{
    public function paths(string $source): array
    {
        return [
            'model'    => $source . '/Models',
            'provider' => $source . '/Providers',
            'task'     => $source . '/Tasks',
        ];
    }
}
