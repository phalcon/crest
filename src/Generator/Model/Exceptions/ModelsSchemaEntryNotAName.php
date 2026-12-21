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
 * An entry of the models.schema list of crest.php is not a name. The
 * entries start at 1.
 */
final class ModelsSchemaEntryNotAName extends Exception
{
    public function __construct(int $entry)
    {
        parent::__construct(sprintf('crest.php: models.schema: entry %d must be the name of a schema', $entry));
    }
}
