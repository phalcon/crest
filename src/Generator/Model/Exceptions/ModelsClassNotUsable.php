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

namespace Crest\Generator\Model\Exceptions;

use function sprintf;

/**
 * A line of models.classes of crest.php has a class name that is not usable.
 */
final class ModelsClassNotUsable extends Exception
{
    public function __construct(string $table, string $class)
    {
        parent::__construct(sprintf(
            "crest.php: models.classes: '%s' gives '%s', which is not a usable class name",
            $table,
            $class
        ));
    }
}
