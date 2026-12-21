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

use Crest\Generator\Model\Sentence;

use function array_map;
use function implode;
use function sprintf;

/**
 * Two tables of the database give one class, and models.classes gives no
 * class to one of them.
 */
final class TablesGiveOneClass extends Exception
{
    /**
     * @param list<string> $group
     * @param list<string> $named
     */
    public function __construct(array $group, string $class, array $named)
    {
        parent::__construct(sprintf(
            'the tables %s give the class %s; add %s to models.classes',
            Sentence::join($group),
            $class,
            implode(' or ', array_map(static fn (string $name): string => "'" . $name . "'", $named))
        ));
    }
}
