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
use Crest\Contracts\Flavor\HasDataMapper;
use Crest\Contracts\Flavor\RegistersProviders;
use Crest\Contracts\Flavor\ServesHttp;

/**
 * The ADR flavor: actions, a Phalcon\DataMapper connection, and a front
 * controller with registerProviders().
 */
final class Adr implements Facts, HasDataMapper, RegistersProviders, ServesHttp
{
    public function paths(string $source): array
    {
        return [
            'action'     => $source . '/Action',
            'middleware' => $source . '/Middleware',
            'provider'   => $source . '/Provider',
            // make:repository (#84).
            'repository' => $source . '/Repository',
            'responder'  => $source . '/Responder',
        ];
    }
}
