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
use Crest\Contracts\Flavor\HasViews;
use Crest\Contracts\Flavor\ServesHttp;

/**
 * The MVC flavor: controllers, models and views.
 */
final class Mvc implements Facts, HasModels, HasViews, ServesHttp
{
    public function paths(string $source): array
    {
        return [
            'controller' => $source . '/Controllers',
            'form'       => $source . '/Forms',
            'model'      => $source . '/Models',
            // One folder for all the modules (#55).
            'module'     => $source . '/Modules',
            'provider'   => $source . '/Providers',
            // The layout of the Phalcon sample applications (vokuro,
            // invo), with one fixed theme.
            'views'      => 'themes/default',
        ];
    }
}
