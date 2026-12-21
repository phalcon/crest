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

/**
 * models.schema of crest.php is not a name or a list of names.
 */
final class ModelsSchemaNotANameOrList extends Exception
{
    public function __construct()
    {
        parent::__construct('crest.php: models.schema must be the name of a schema, or a list of names');
    }
}
