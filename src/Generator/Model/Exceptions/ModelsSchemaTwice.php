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
 * The models.schema list of crest.php has a schema two times.
 */
final class ModelsSchemaTwice extends Exception
{
    public function __construct(string $schema)
    {
        parent::__construct(sprintf("crest.php: models.schema has the schema '%s' two times", $schema));
    }
}
