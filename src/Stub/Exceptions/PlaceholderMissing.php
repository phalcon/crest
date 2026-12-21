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

namespace Crest\Stub\Exceptions;

use function sprintf;

/**
 * A published stub does not have a placeholder that crest needs. The text
 * tells how to publish the stub again. `new` gives the flavor, because it
 * runs outside a project, and stub:publish then needs --flavor.
 */
final class PlaceholderMissing extends Exception
{
    public function __construct(string $path, string $placeholder, string $name, ?string $flavor = null)
    {
        parent::__construct(
            sprintf(
                'the published stub %s has no {{ %s }}; publish it again with crest stub:publish %s%s --force, '
                . 'and make your changes in it again',
                $path,
                $placeholder,
                $name,
                null === $flavor ? '' : ' --flavor=' . $flavor
            )
        );
    }
}
