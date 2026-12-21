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
 * A line of models.classes of crest.php has a class that is not a string.
 */
final class ModelsClassNotAString extends Exception
{
    public function __construct(string $table)
    {
        parent::__construct(sprintf("crest.php: models.classes: the class of '%s' must be a string", $table));
    }
}
