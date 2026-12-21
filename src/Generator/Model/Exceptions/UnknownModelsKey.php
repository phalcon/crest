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
 * The models key of crest.php has a key that crest does not know.
 */
final class UnknownModelsKey extends Exception
{
    public function __construct(int | string $key)
    {
        parent::__construct(sprintf(
            "crest.php: models has an unknown key '%s'; the keys are classes, camelCase, getSet and schema",
            $key
        ));
    }
}
