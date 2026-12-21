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
 * The read phase of one table (ModelReader::read()): what the write phase
 * writes and prints. No file changes in the read phase.
 */
final readonly class ModelPlan
{
    /**
     * @param list<string>                              $accessors     The lines about the getters and the setters (#70)
     * @param array<string, string>                     $attributes    The PropertyName attributes of the next base,
     *                                                                 column => name
     * @param string                                    $base          The class of the base
     * @param string                                    $baseFile      The file of the base
     * @param string                                    $baseNamespace The namespace of the base
     * @param string                                    $class         The class of the model
     * @param string                                    $command       The command to run again (ModelReader::command())
     * @param list<string>                              $dropped       One line for each PropertyName attribute that
     *                                                                 crest drops
     * @param string                                    $file          The file of the model
     * @param bool                                      $getSet        models.getSet (#70)
     * @param array<string, string>                     $map           The pairs of columnMap(); empty when each
     *                                                                 property has the name of its column
     * @param array<string, string>                     $names         The column and its property
     * @param string                                    $namespace     The namespace of the model
     * @param string|null                               $note          The Note line for the old files of the table
     *                                                                 (#71), or null
     * @param array<string, string>                     $properties    The column and its PHP type
     * @param ModelRelations                            $relations     The relations, and the skipped and the dropped
     *                                                                 lines
     * @param array<string, array{string, string}>|null $renamed       The column, and its old and its new property;
     *                                                                 null for a columnMap() that crest cannot read
     * @param list<string>                              $run           The tables whose relations use a renamed
     *                                                                 property, and that the run does not write
     * @param string|null                               $schema        The schema of the table (#69), or null
     * @param string                                    $source        The table, with no schema
     * @param string                                    $table         The name of the table (#86)
     */
    public function __construct(
        public array $accessors,
        public array $attributes,
        public string $base,
        public string $baseFile,
        public string $baseNamespace,
        public string $class,
        public string $command,
        public array $dropped,
        public string $file,
        public bool $getSet,
        public array $map,
        public array $names,
        public string $namespace,
        public ?string $note,
        public array $properties,
        public ModelRelations $relations,
        public ?array $renamed,
        public array $run,
        public ?string $schema,
        public string $source,
        public string $table,
    ) {
    }
}
