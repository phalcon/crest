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

namespace Crest\Generator\Scaffold;

use Crest\Database\Exceptions\CompositePrimaryKey;
use Crest\Database\Exceptions\NoPrimaryKey;
use Crest\Generator\Scaffold\Exceptions\NoFormColumns;
use Crest\Generator\Scaffold\Exceptions\ProjectHasNoViews;
use Crest\Generator\Scaffold\Exceptions\PropertyGivesAModelMethod;
use Crest\Generator\Scaffold\Exceptions\TemplateEngineNotKnown;
use Crest\Project\ClassName;
use Crest\Project\Config;
use Phalcon\Db\ColumnInterface;
use Phalcon\Mvc\Model;

use function array_filter;
use function array_values;
use function count;
use function in_array;
use function method_exists;

/**
 * The checks of make:scaffold. Each comes before the first write (spec 3.4),
 * so a run that stops leaves the project as it was.
 */
final class ScaffoldChecks
{
    /**
     * Form::bind() calls set<Name>() on the entity when it exists, and
     * Form::getValue() calls get<Name>(). So a column `source` calls
     * Model::setSource(), and each save fails. PHP finds a method without
     * regard to case, as Form::toCamelize() needs.
     *
     * @param array<int|string, string> $names The column and its property
     */
    public static function accessors(array $names, string $table): void
    {
        foreach ($names as $column => $property) {
            $name = ClassName::studly($property);

            if (
                true === method_exists(Model::class, 'get' . $name)
                || true === method_exists(Model::class, 'set' . $name)
            ) {
                // PHP makes a numeric column an integer key.
                throw new PropertyGivesAModelMethod((string) $column, $property, $table);
            }
        }
    }

    /**
     * The view engine of the project (#85): phtml or volt. Config gives it in
     * lowercase.
     */
    public static function engine(Config $config): string
    {
        $engine = $config->templateEngine();

        if (false === in_array($engine, [Config::PHTML, Config::VOLT], true)) {
            throw new TemplateEngineNotKnown($engine);
        }

        return $engine;
    }

    /**
     * The pages need a column that the form can edit.
     */
    public static function formColumns(FormElements $elements, string $table): void
    {
        if (0 === $elements->editCount) {
            throw new NoFormColumns($table);
        }
    }

    /**
     * The column of the primary key: the pages find a row by one column.
     *
     * @param array<ColumnInterface> $columns
     */
    public static function primaryKey(array $columns, string $table): ColumnInterface
    {
        $keys = array_values(
            array_filter($columns, static fn (ColumnInterface $column): bool => $column->isPrimary())
        );

        if ([] === $keys) {
            throw new NoPrimaryKey($table, 'make:scaffold');
        }

        if (1 < count($keys)) {
            throw new CompositePrimaryKey($table, 'make:scaffold');
        }

        return $keys[0];
    }

    /**
     * The pages are views (#83).
     */
    public static function views(Config $config): void
    {
        if (false === $config->hasViews()) {
            throw new ProjectHasNoViews();
        }
    }
}
