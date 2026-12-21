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

namespace Crest\Project\Exceptions;

use function sprintf;

/**
 * An entry of the `new` key of crest.php is not a list of strings.
 */
final class StepNotAList extends Exception
{
    /**
     * @param int $entry The number of the entry, from 1
     */
    public function __construct(int $entry)
    {
        parent::__construct(
            sprintf("'new' entry %d in crest.php must be a list of strings, e.g. ['crest', 'up']", $entry)
        );
    }
}
