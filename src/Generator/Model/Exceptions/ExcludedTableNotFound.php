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

use function implode;

/**
 * A table of --exclude is not a table of the database. The hint names the
 * tables with another case, or is empty.
 */
final class ExcludedTableNotFound extends Exception
{
    /**
     * @param list<string> $unknown
     */
    public function __construct(array $unknown, string $hint)
    {
        parent::__construct('--exclude: the database has no table ' . implode(', ', $unknown) . $hint);
    }
}
