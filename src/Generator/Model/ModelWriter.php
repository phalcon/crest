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

use Crest\Stub\ArtifactWriter;
use Crest\Stub\Outcome;

/**
 * The write phase of one table (#46): the base, which crest writes again when
 * it changes (ArtifactWriter::renderOwned()), and the model, which crest
 * writes one time (ArtifactWriter::renderOnce()).
 */
final class ModelWriter
{
    public function __construct(
        private readonly ArtifactWriter $writer,
        private readonly ModelFragments $fragments,
    ) {
    }

    /**
     * Writes the base of the table. The caller writes it first: a model
     * never exists without its base.
     */
    public function base(ModelPlan $plan): Outcome
    {
        $relations = $plan->relations;

        return $this->writer->renderOwned(
            $plan->baseFile,
            'model-base',
            [
                'aliases'    => PropertyNames::attributes($plan->attributes)
                    . RelationAliases::attributes($relations->relations),
                'aliasNote'  => PropertyNames::note($plan->attributes)
                    . RelationAliases::note($relations->relations),
                'class'      => $plan->base,
                'columnMap'  => $this->fragments->columnMap($plan->map),
                'methods'    => $this->fragments->methods($plan->properties, $plan->names, $plan->getSet),
                'name'       => $plan->table,
                'namespace'  => $plan->baseNamespace,
                'properties' => $this->fragments->properties($plan->properties, $plan->names, $plan->getSet),
                'relations'  => $this->fragments->relations($relations),
                'schema'     => $this->fragments->schema($plan->schema),
                'table'      => $plan->source,
            ]
        );
    }

    /**
     * Writes the model of the table, one time: a model that exists stays,
     * unless $force is true.
     */
    public function model(ModelPlan $plan, bool $force): Outcome
    {
        return $this->writer->renderOnce(
            $plan->file,
            ModelReader::KEY,
            [
                'base'          => $plan->base,
                'baseNamespace' => $plan->baseNamespace,
                'class'         => $plan->class,
                'namespace'     => $plan->namespace,
            ],
            $force
        );
    }
}
