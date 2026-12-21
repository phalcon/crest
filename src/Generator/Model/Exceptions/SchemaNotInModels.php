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
 * A name has a schema that models.schema of crest.php does not have.
 */
final class SchemaNotInModels extends Exception
{
    public function __construct(?string $schema, string $name)
    {
        parent::__construct(sprintf("the schema '%s' of '%s' is not in models.schema", $schema, $name));
    }
}
