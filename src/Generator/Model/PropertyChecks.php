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
use Crest\Generator\Model\Exceptions\ColumnNameHasAMethod;
use Crest\Generator\Model\Exceptions\ColumnNameNotUsable;
use Crest\Generator\Model\Exceptions\ColumnsShareMethods;
use Crest\Generator\Model\Exceptions\GivenNameHasAMethod;
use Crest\Generator\Model\Exceptions\GivenNameNotUsable;
use Crest\Generator\Model\Exceptions\StoredNameNotUsable;
use Crest\Project\ClassName;
use Phalcon\Mvc\Model;

use function method_exists;
use function preg_match;
use function property_exists;
use function sprintf;
use function strtolower;

/**
 * The checks of the final property names of a table (spec 3.2, #70). Each
 * error names the source of the name: --property, an attribute, or the
 * column and the rule.
 *
 * @phpstan-import-type Names from ModelTypes
 */
final class PropertyChecks
{
    public const MODEL = 'has the name of a property of ' . Model::class;

    /**
     * @param array<string, array<array-key, string>> $given  --property: the column and its name, by table
     * @param array<string, Names>                    $stored The PropertyName attributes of each base, by table
     * @param array<string, string>                   $files  The base of each table of $stored, for the errors
     */
    public function __construct(
        private readonly array $given,
        private readonly array $stored,
        private readonly array $files,
    ) {
    }

    /**
     * A property name that the base can declare: an identifier, and not a
     * property of the Phalcon model. A typed property with the name of a
     * property of the model is a fatal error, also when that property is
     * protected. property_exists() reads the Phalcon of the project.
     */
    public static function usable(string $name): bool
    {
        return 1 === preg_match(ClassName::PATTERN, $name) && false === property_exists(Model::class, $name);
    }

    /**
     * The getter or the setter of the property that Phalcon\Mvc\Model has,
     * else null.
     */
    private static function taken(string $method): ?string
    {
        if (true === method_exists(Model::class, 'get' . $method)) {
            return 'get' . $method;
        }

        if (true === method_exists(Model::class, 'set' . $method)) {
            return 'set' . $method;
        }

        return null;
    }

    /**
     * The checks of the getters and the setters (#70, spec 3.4), with the key
     * only. A method of Phalcon\Mvc\Model (conflict a) names its source, as
     * name() does. Two properties that give one method name (conflict b)
     * stop too: PHP method names are not case-sensitive.
     *
     * @param array<string, string> $properties The column and its property
     */
    public function methods(string $table, array $properties): void
    {
        $owners = [];

        foreach ($properties as $column => $name) {
            // PHP makes a numeric column an integer key.
            $column = (string) $column;
            $method = ClassName::studly($name);
            $taken  = self::taken($method);

            if (null !== $taken) {
                $has = sprintf('gives the method %s(), which %s has', $taken, Model::class);

                if (true === isset($this->given[$table][$column])) {
                    throw new GivenNameHasAMethod($name, $taken);
                }

                if (true === isset($this->stored[$table][$column])) {
                    throw new StoredNameNotUsable(
                        $this->files[$table] ?? '',
                        $this->stored[$table][$column]['line'],
                        $name,
                        $has
                    );
                }

                throw new ColumnNameHasAMethod($column, $table, $taken);
            }

            $key = strtolower($method);

            if (true === isset($owners[$key])) {
                [$first, $firstMethod] = $owners[$key];

                throw new ColumnsShareMethods($first, $column, $table, $firstMethod);
            }

            $owners[$key] = [$column, $method];
        }
    }

    /**
     * The checks of one final name (spec 3.2). Each error names the source
     * of the name: --property, an attribute, or the column and the rule.
     */
    public function name(string $table, string $column, string $name): void
    {
        if (true === self::usable($name)) {
            return;
        }

        $model = 1 === preg_match(ClassName::PATTERN, $name);

        if (true === isset($this->given[$table][$column])) {
            throw new GivenNameNotUsable($column, $name, $model);
        }

        if (true === isset($this->stored[$table][$column])) {
            throw new StoredNameNotUsable(
                $this->files[$table] ?? '',
                $this->stored[$table][$column]['line'],
                $name,
                true === $model ? self::MODEL : 'is not usable'
            );
        }

        throw new ColumnNameNotUsable($column, $table, $name, $model);
    }
}
