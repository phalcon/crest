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

namespace Crest\Generator\Action\Exceptions;

use function sprintf;

/**
 * The running crest has no Phalcon, so it cannot read the routes.
 */
final class NoPhalcon extends Exception
{
    /**
     * @param string $folder The folder of the running crest
     */
    public function __construct(string $folder)
    {
        parent::__construct(sprintf(
            "%s has no Phalcon: install phalcon/phalcon or enable ext-phalcon, or set 'runtime' to docker in crest.php",
            $folder
        ));
    }
}
