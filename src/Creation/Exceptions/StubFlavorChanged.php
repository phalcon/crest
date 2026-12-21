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

use function sprintf;
use function var_export;

/**
 * The crest.php that `crest new` wrote has another flavor: a published
 * project-config copy has a fixed flavor.
 */
final class StubFlavorChanged extends Exception
{
    public function __construct(mixed $flavor, string $expected)
    {
        parent::__construct(
            sprintf(
                "the flavor is %s, not '%s'; keep 'flavor' => '{{ flavor }}' in the stub",
                var_export($flavor, true),
                $expected
            )
        );
    }
}
