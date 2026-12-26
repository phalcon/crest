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
use Crest\Contracts\Flavor\ServesHttp;

/**
 * The Micro flavor (#17): handler classes of a Phalcon Micro application,
 * with models and providers as in MVC.
 */
final class Micro implements Facts, HasModels, ServesHttp
{
    public function paths(string $source): array
    {
        return [
            'handler'    => $source . '/Handlers',
            'middleware' => $source . '/Middleware',
            'model'      => $source . '/Models',
            'provider'   => $source . '/Providers',
        ];
    }
}
