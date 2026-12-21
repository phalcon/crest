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

namespace Crest\Generator\Model;

use Crest\Contracts\Generator\Model\ModelTypes;

/**
 * What make:model read from a model base (BaseFileParser).
 *
 * @phpstan-import-type Names from ModelTypes
 * @phpstan-import-type Stored from ModelTypes
 */
final readonly class BaseFile
{
    /**
     * @param Stored                     $aliases    The alias and the line of each RelationAlias, by key
     * @param Names                      $properties The name and the line of each PropertyName, by column
     * @param array<string, string>|null $map        The pairs of columnMap(); null for no columnMap()
     * @param bool                       $readable   False for a columnMap() that crest cannot read
     * @param list<string>               $declared   The properties that the class declares
     * @param list<string>               $methods    The methods that the class declares, in lower case (#70)
     */
    public function __construct(
        public array $aliases,
        public array $properties,
        public ?array $map,
        public bool $readable,
        public array $declared,
        public array $methods,
    ) {
    }
}
