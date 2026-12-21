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

/**
 * The models key of crest.php (#53, spec 3.1), after the checks of
 * ModelSettingsReader.
 */
final readonly class ModelSettings
{
    /**
     * @param array<string, string> $classes   models.classes: the table and its class
     * @param bool                  $camelCase models.camelCase: the camelCase rule for the property of a column
     * @param list<string>          $schemas   models.schema: the schemas, the first is the default; empty for no key
     * @param bool                  $getSet    models.getSet: a getter and a setter for each property (#70)
     */
    public function __construct(
        public array $classes,
        public bool $camelCase,
        public array $schemas,
        public bool $getSet,
    ) {
    }
}
