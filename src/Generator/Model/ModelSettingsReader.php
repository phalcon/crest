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

use Crest\Generator\Model\Exceptions\ModelsCamelCaseNotABool;
use Crest\Generator\Model\Exceptions\ModelsClassesNotAnArray;
use Crest\Generator\Model\Exceptions\ModelsClassesShareAClass;
use Crest\Generator\Model\Exceptions\ModelsClassNotAString;
use Crest\Generator\Model\Exceptions\ModelsClassNotUsable;
use Crest\Generator\Model\Exceptions\ModelsClassReserved;
use Crest\Generator\Model\Exceptions\ModelsGetSetNotABool;
use Crest\Generator\Model\Exceptions\ModelsNamesOneTable;
use Crest\Generator\Model\Exceptions\ModelsNotAnArray;
use Crest\Generator\Model\Exceptions\ModelsSchemaEmpty;
use Crest\Generator\Model\Exceptions\ModelsSchemaEntryNotAName;
use Crest\Generator\Model\Exceptions\ModelsSchemaNotANameOrList;
use Crest\Generator\Model\Exceptions\ModelsSchemaTwice;
use Crest\Generator\Model\Exceptions\UnknownModelsKey;
use Crest\Project\ClassName;

use function array_is_list;
use function array_keys;
use function array_values;
use function count;
use function in_array;
use function is_array;
use function is_bool;
use function is_string;
use function preg_match;
use function sort;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;
use function trim;

use const SORT_STRING;

/**
 * Reads the models key of crest.php (spec 3.1). A key that is not correct
 * stops make:model before crest boots the project.
 */
final class ModelSettingsReader
{
    /**
     * The keys of models in crest.php.
     */
    private const KEYS = ['classes', 'camelCase', 'getSet', 'schema'];

    /**
     * Checks the models key of crest.php (spec 3.1), before crest boots the
     * project. Config gives the key as the file has it, so a bad key stops
     * only make:model.
     */
    public static function read(mixed $models): ModelSettings
    {
        if (false === is_array($models)) {
            throw new ModelsNotAnArray();
        }

        foreach (array_keys($models) as $key) {
            if (false === in_array($key, self::KEYS, true)) {
                throw new UnknownModelsKey($key);
            }
        }

        $classes   = $models['classes'] ?? [];
        $camelCase = $models['camelCase'] ?? false;

        if (false === is_array($classes)) {
            throw new ModelsClassesNotAnArray();
        }

        if (false === is_bool($camelCase)) {
            throw new ModelsCamelCaseNotABool();
        }

        // A null value counts as no value, as for camelCase (#70).
        $getSet = $models['getSet'] ?? false;

        if (false === is_bool($getSet)) {
            throw new ModelsGetSetNotABool();
        }

        $schemas = self::schemaList($models['schema'] ?? null);

        return new ModelSettings(
            self::defaultKeys(self::classes($classes), $schemas[0] ?? null),
            $camelCase,
            $schemas,
            $getSet
        );
    }

    /**
     * Checks each line of models.classes: a usable class name that PHP does
     * not reserve (the rules of ClassName::fromTable()), and no class for two
     * tables, without regard to case. A class that is the default class of
     * another table is found by the same-class check of --all (#52).
     *
     * @param array<mixed> $lines
     *
     * @return array<string, string>
     */
    private static function classes(array $lines): array
    {
        $classes = [];
        $same    = [];

        foreach ($lines as $table => $class) {
            $table = (string) $table;

            if (false === is_string($class)) {
                throw new ModelsClassNotAString($table);
            }

            if (0 === preg_match(ClassName::PATTERN, $class)) {
                throw new ModelsClassNotUsable($table, $class);
            }

            if (true === in_array(strtolower($class), ClassName::RESERVED, true)) {
                throw new ModelsClassReserved($table, $class);
            }

            $classes[$table]            = $class;
            $same[strtolower($class)][] = $table;
        }

        foreach ($same as $tables) {
            if (1 === count($tables)) {
                continue;
            }

            sort($tables, SORT_STRING);

            // The message names each class: User and USER are two classes
            // that PHP sees as one.
            $distinct = [];

            foreach ($tables as $table) {
                $distinct[$classes[$table]] = $classes[$table];
            }

            $named = array_values($distinct);

            throw new ModelsClassesShareAClass($tables, $named);
        }

        return $classes;
    }

    /**
     * The lines of models.classes with the key <default>.<table> as the key
     * <table> (#86): a name with no schema is a table of the default schema,
     * so the two keys name one table, and two lines for it stop.
     *
     * @param array<string, string> $classes
     *
     * @return array<string, string>
     */
    private static function defaultKeys(array $classes, ?string $default): array
    {
        $keys  = [];
        $named = [];

        foreach ($classes as $table => $class) {
            $table = (string) $table;
            $key   = null !== $default && true === str_starts_with($table, $default . '.')
                ? substr($table, strlen($default) + 1)
                : $table;

            if (true === isset($named[$key])) {
                throw new ModelsNamesOneTable($named[$key], $table);
            }

            $keys[$key]  = $class;
            $named[$key] = $table;
        }

        return $keys;
    }

    /**
     * Checks models.schema (#86): a name, or a list of names with no name two
     * times. A null value counts as no value. Crest keeps each name as the
     * file gives it. The compare of two names is without regard to case: two
     * names that differ only in case are a mistake.
     *
     * @return list<string>
     */
    private static function schemaList(mixed $schema): array
    {
        if (null === $schema) {
            return [];
        }

        if (true === is_string($schema) && '' !== trim($schema)) {
            return [$schema];
        }

        if (false === is_array($schema) || false === array_is_list($schema)) {
            throw new ModelsSchemaNotANameOrList();
        }

        if ([] === $schema) {
            throw new ModelsSchemaEmpty();
        }

        $seen = [];

        foreach ($schema as $index => $entry) {
            if (false === is_string($entry) || '' === trim($entry)) {
                throw new ModelsSchemaEntryNotAName($index + 1);
            }

            $lower = strtolower($entry);

            if (true === in_array($lower, $seen, true)) {
                throw new ModelsSchemaTwice($entry);
            }

            $seen[] = $lower;
        }

        return $schema;
    }
}
