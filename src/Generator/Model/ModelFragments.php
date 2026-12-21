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

use Crest\Project\ClassName;
use Crest\Stub\Stub;

use function array_map;
use function count;
use function implode;
use function max;
use function sprintf;
use function str_pad;
use function strlen;
use function var_export;

/**
 * The fragments of a model base (#51, #53, #69, #70): the stubs whose text
 * goes into model-base. A project can publish each fragment and change it.
 */
final class ModelFragments
{
    public function __construct(private readonly Stub $stub)
    {
    }

    /**
     * The columnMap() of the base: '' when each property has the name of its
     * column. Else each column and its property, in the order of the table:
     * Phalcon needs each column in the map (spec 3.4).
     *
     * @param array<string, string> $map
     */
    public function columnMap(array $map): string
    {
        if ([] === $map) {
            return '';
        }

        $width = 0;

        foreach (ModelReader::strings($map) as $column) {
            $width = max($width, strlen(var_export($column, true)));
        }

        $pairs = '';

        foreach ($map as $column => $name) {
            $pairs .= sprintf(
                "            %s => %s,\n",
                str_pad(var_export((string) $column, true), $width),
                var_export($name, true)
            );
        }

        return $this->stub->render(
            Stub::FRAGMENT_PREFIX . 'model-column-map',
            ['pairs' => $pairs]
        );
    }

    /**
     * With models.getSet, one fragment-model-get-set for each column, in the
     * order of the table: the getter and the setter of its property (#70,
     * spec 3.2). The name part of the methods is ClassName::studly() of the
     * property. Empty with no key.
     *
     * @param array<string, string> $properties The column name and its PHP type
     * @param array<string, string> $names      The column name and its property
     */
    public function methods(array $properties, array $names, bool $getSet): string
    {
        if (false === $getSet) {
            return '';
        }

        $stub = $this->stub;
        $text = '';

        foreach ($properties as $column => $type) {
            $text .= $stub->render(
                Stub::FRAGMENT_PREFIX . 'model-get-set',
                ['method' => ClassName::studly($names[$column]), 'property' => $names[$column], 'type' => $type]
            );
        }

        return $text;
    }

    /**
     * One fragment-model-property for each column, in the order of the
     * table, with the property name of the column. A project can publish the
     * fragment and change it. With models.getSet, the properties are
     * protected (#70).
     *
     * @param array<string, string> $properties The column name and its PHP type
     * @param array<string, string> $names      The column name and its property
     */
    public function properties(array $properties, array $names, bool $getSet): string
    {
        $stub = $this->stub;
        $text = '';

        foreach ($properties as $column => $type) {
            $text .= $stub->render(
                Stub::FRAGMENT_PREFIX . 'model-property',
                [
                    'column'     => (string) $column,
                    'property'   => $names[$column],
                    'type'       => $type,
                    'visibility' => true === $getSet ? 'protected' : 'public',
                ]
            );
        }

        return $text;
    }

    /**
     * One fragment-model-belongs-to or fragment-model-has-many for each
     * relation, in the order of ModelRelations. A project can publish the
     * fragments and change them.
     */
    public function relations(ModelRelations $relations): string
    {
        $stub = $this->stub;
        $text = '';

        foreach ($relations->relations as $relation) {
            $text .= $stub->render(
                Stub::FRAGMENT_PREFIX . 'model-' . $relation['kind'],
                [
                    'alias'      => $relation['alias'],
                    'class'      => $relation['class'],
                    'fields'     => $this->names($relation['fields']),
                    'referenced' => $this->names($relation['referenced']),
                ]
            );
        }

        return $text;
    }

    /**
     * The setSchema() line of the base (#69): '' with no schema, so the base
     * is the same as before #69. var_export() escapes a quote in the name. A
     * project can publish the fragment and change it.
     */
    public function schema(?string $schema): string
    {
        if (null === $schema) {
            return '';
        }

        return $this->stub->render(
            Stub::FRAGMENT_PREFIX . 'model-schema',
            ['schema' => var_export($schema, true)]
        );
    }

    /**
     * One quoted column name, or an array of names for a composite key.
     * var_export() escapes a quote in a name.
     *
     * @param list<string> $columns
     */
    private function names(array $columns): string
    {
        $quoted = array_map(static fn (string $column): string => var_export($column, true), $columns);

        if (1 === count($quoted)) {
            return $quoted[0];
        }

        return '[' . implode(', ', $quoted) . ']';
    }
}
