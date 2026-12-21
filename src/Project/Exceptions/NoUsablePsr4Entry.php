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

namespace Crest\Project\Exceptions;

use function array_map;
use function implode;
use function sprintf;

/**
 * composer.json has no psr-4 entry whose folder exists.
 */
final class NoUsablePsr4Entry extends Exception
{
    /**
     * @param list<string> $missing The psr-4 folders that do not exist; an
     *                              empty list when the map is empty
     */
    public function __construct(array $missing)
    {
        parent::__construct(
            [] === $missing
                ? 'no usable psr-4 autoload entry found in composer.json; add one, e.g. "App\\\\": "app/", '
                    . "run 'composer dump-autoload', then run 'crest init'"
                : sprintf(
                    'no usable psr-4 autoload entry found in composer.json; these psr-4 directories do not exist: %s',
                    implode(', ', array_map(static fn (string $folder): string => "'" . $folder . "'", $missing))
                )
        );
    }
}
