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
 * The values of one ModelRelations::of() that each relation of the table
 * needs (#51, #53).
 *
 * @phpstan-import-type Stored from ModelTypes
 */
final readonly class RelationContext
{
    /**
     * @param ModelNames   $names      The classes and the property names (#53)
     * @param string       $namespace  The namespace of the models
     * @param list<string> $properties The property names of the table, for the alias check
     * @param Stored       $stored     The attributes in the base, by key
     * @param string       $file       The base, for the errors about the attributes
     */
    public function __construct(
        public ModelNames $names,
        public string $namespace,
        public array $properties,
        public array $stored,
        public string $file,
    ) {
    }
}
