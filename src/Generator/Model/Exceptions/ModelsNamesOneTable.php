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
 * Two lines of models.classes of crest.php name one table: one with the
 * default schema, and one without.
 */
final class ModelsNamesOneTable extends Exception
{
    public function __construct(string $first, string $table)
    {
        parent::__construct(sprintf("crest.php: models.classes: '%s' and '%s' name one table", $first, $table));
    }
}
