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

use Crest\Contracts\Generator\Model\Exceptions\ModelThrowable;
use Crest\Contracts\Project\Exceptions\ProjectThrowable;
use Crest\Contracts\Stub\Exceptions\StubThrowable;
use Crest\Database\ColumnTypes;
use Crest\Database\ForeignKeys;
use Crest\Database\TableList;
use Crest\Project\ClassName;
use Crest\Project\Config;
use Crest\Stub\ArtifactWriter;
use Crest\Stub\PlaceholderCheck;
use Crest\Stub\Stub;
use Phalcon\Db\Adapter\AdapterInterface;

use function array_diff;
use function array_filter;
use function array_keys;
use function array_map;
use function array_merge;
use function array_values;
use function file_get_contents;
use function is_file;
use function sprintf;
use function str_contains;
use function strtolower;

/**
 * The read phase of make:model for one table (#46, #50 to #53): the base, the
 * names, the relations and the lines about them, in a ModelPlan. No file
 * changes here, so an error leaves the files of the table as they are.
 */
final class ModelReader
{
    /**
     * The key of the `model` path in crest.php, and the name of the stub of
     * the model.
     */
    public const KEY = 'model';

    private const BASE_FOLDER = 'Base';

    private const BASE_SUFFIX = 'Base';

    /**
     * The stubs that a base with models.getSet needs, with the placeholders
     * of #70. With no key, crest renders the values, and a copy that a project
     * published before #70 drops them.
     */
    private const GET_SET_PLACEHOLDERS = [
        'model-base'                             => 'methods',
        Stub::FRAGMENT_PREFIX . 'model-property' => 'visibility',
    ];

    /**
     * The Note line for the old files of a table whose class now comes from
     * models.classes (#71): with only the old base, and with the old model
     * and the old base. The last %s is the end of the line.
     */
    private const OLD_FILE = 'Note: the old file of %s stays: %s; move your code to %s, delete it%s';

    private const OLD_FILES = 'Note: the old files of %s stay: %s and %s; move your code to %s, delete them%s';

    /**
     * The stubs that a base with a columnMap() needs, with the placeholder
     * of #53 in each one.
     */
    private const PLACEHOLDERS = [
        'model-base'                             => 'columnMap',
        Stub::FRAGMENT_PREFIX . 'model-property' => 'property',
    ];

    /**
     * The stub that a base with setSchema() needs, with the placeholder of
     * #69.
     */
    private const SCHEMA_PLACEHOLDERS = ['model-base' => 'schema'];

    public function __construct(private readonly Stub $stub)
    {
    }

    /**
     * The base of a class, in the Base subfolder of the folder of the models:
     * the `model` path, or the Models folder of the module.
     */
    public static function baseFile(string $path, string $class): string
    {
        return $path . '/' . self::BASE_FOLDER . '/' . $class . self::BASE_SUFFIX . '.php';
    }

    /**
     * Reads the base of each table one time, and gives its PropertyName
     * attributes to $names (spec 3.2). A table that gives no class has no
     * base. A base that crest cannot read fails each relation that needs its
     * names, and with --all its own table.
     *
     * @param list<string> $tables
     *
     * @return array{ModelNames, array<string, BaseFile|ModelThrowable|StubThrowable>}
     */
    public static function bases(ModelNames $names, array $tables, string $path): array
    {
        $bases = [];

        foreach ($tables as $table) {
            try {
                $file = self::baseFile($path, $names->tableClasses->classOf($table));
            } catch (ModelThrowable | ProjectThrowable) {
                continue;
            }

            try {
                $bases[$table] = BaseFileParser::read($file);
                $names         = $names->withStored($table, $bases[$table]->properties, $file);
            } catch (ModelThrowable | StubThrowable $exception) {
                $bases[$table] = $exception;
                $names         = $names->withFailed($table, $exception);
            }
        }

        return [$names, $bases];
    }

    /**
     * The command that the lines of make:model tell the developer to run
     * again. With --module, it names the module, so that the related models
     * go into the same module (#55).
     */
    public static function command(?ModuleLocation $module): string
    {
        return null === $module ? 'make:model' : 'make:model --module=' . $module->key;
    }

    /**
     * The folder and the namespace of the models: the `model` path, or the
     * Models folder of the module (#55). A `model` path that no psr-4 entry
     * covers stops the command.
     *
     * @return array{string, string}
     */
    public static function folder(Config $config, ?ModuleLocation $module): array
    {
        return (new ArtifactFolder($config, $module))->of(self::KEY, ModuleLocation::MODELS);
    }

    /**
     * The keys of the array, as strings: PHP makes a numeric key an integer.
     *
     * @param array<array-key, mixed> $array
     *
     * @return list<string>
     */
    public static function strings(array $array): array
    {
        return array_map(static fn (int | string $key): string => (string) $key, array_keys($array));
    }

    /**
     * The class of the table, or null for a table that gives no class.
     */
    private static function classOrNull(ModelNames $names, string $table): ?string
    {
        try {
            return $names->tableClasses->classOf($table);
        } catch (ModelThrowable | ProjectThrowable) {
            return null;
        }
    }

    /**
     * Whether a property does not have the name of its column: then the base
     * needs a columnMap() (spec 3.4).
     *
     * @param array<string, string> $names The column and its property
     */
    private static function mapped(array $names): bool
    {
        foreach ($names as $column => $name) {
            if ((string) $column !== $name) {
                return true;
            }
        }

        return false;
    }

    /**
     * The Note line for the old files of the table (#71), or null. The class
     * of the table comes from models.classes, so crest writes a new model and
     * a new base, and the old files stay. There is a line only when:
     *
     * 1. the table gives a default class;
     * 2. no table gives the default class, without regard to case. The
     *    tables are the tables of models.classes and of the database, and
     *    ForeignKeys::read() puts the table itself in them. When the table
     *    itself gives the default class, there are no old files: PHP sees
     *    User and USER as one class, and a file system that ignores case
     *    sees one file. When another table gives it, the old base can be
     *    the base of that table;
     * 3. the old base exists and has ArtifactWriter::MARKER.
     *
     * The line also names the related tables that give a class and that this
     * run does not write: their bases have relations with the old class.
     *
     * The names, the keys, the folder, the command to run again and the
     * tables that the run writes come from $context.
     */
    private static function oldFiles(ModelContext $context, string $table, string $class): ?string
    {
        $names = $context->names;
        $keys  = $context->keys;
        $path  = $context->path;

        // A table of another schema is <schema>.<table> (#86).
        try {
            $default = ClassName::fromTable($names->schemaNames->tableOf($table));
        } catch (ProjectThrowable) {
            return null;
        }

        foreach ([...$names->tableClasses->mapped(), ...$keys->tables()] as $other) {
            $found = self::classOrNull($names, $other);

            if (null !== $found && strtolower($found) === strtolower($default)) {
                return null;
            }
        }

        // Suppressed: a missing or unreadable old base gives no line. The
        // line is information, so it does not stop the command.
        $base     = self::baseFile($path, $default);
        $contents = @file_get_contents($base);

        if (false === $contents || false === str_contains($contents, ArtifactWriter::MARKER)) {
            return null;
        }

        $run = [];

        foreach (array_diff($keys->related($table), $context->written) as $other) {
            if (null !== self::classOrNull($names, $other)) {
                $run[] = $other;
            }
        }

        $then  = [] === $run ? '' : ', then run ' . $context->command . ' for ' . Sentence::join($run);
        $model = $path . '/' . $default . '.php';

        return true === is_file($model)
            ? sprintf(self::OLD_FILES, $table, $model, $base, $class, $then)
            : sprintf(self::OLD_FILE, $table, $base, $class, $then);
    }

    /**
     * The read phase of one table: the relations, the names and the lines
     * about them, after the columns, the base and the final names, which the
     * caller reads first. No file changes here, so an error leaves the files
     * of the table as they are.
     *
     * @param array<string, string> $columns The column name and its PHP type
     * @param array<string, string> $final   The column name and its property
     */
    public function read(
        ModelContext $context,
        string $table,
        string $class,
        BaseFile $base,
        array $columns,
        array $final
    ): ModelPlan {
        $names     = $context->names;
        $keys      = $context->keys;
        $namespace = $context->namespace;
        $baseFile  = self::baseFile($context->path, $class);
        $list      = self::strings($columns);
        $mapped    = self::mapped($final);

        // An alias of an attribute that crest cannot write stops the read
        // phase, and no file changes.
        $relations = ModelRelations::of(
            $keys,
            $table,
            new RelationContext($names, $namespace, array_values($final), $base->aliases, $baseFile)
        );

        if (true === $mapped) {
            $this->checkStubs(self::PLACEHOLDERS);
        }

        $schema = $names->schemaNames->schemaOf($table);

        if (null !== $schema) {
            $this->checkStubs(self::SCHEMA_PLACEHOLDERS);
        }

        $getSet = $names->settings->getSet;

        if (true === $getSet) {
            $this->checkStubs(self::GET_SET_PLACEHOLDERS);
        }

        $changes = new BaseChanges($base);
        $renamed = $changes->renamed($final);

        return new ModelPlan(
            accessors: ModelReport::accessors($changes, $final, $getSet, $baseFile),
            attributes: $names->columnProperties->attributes($table, $list),
            base: $class . self::BASE_SUFFIX,
            baseFile: $baseFile,
            baseNamespace: $namespace . '\\' . self::BASE_FOLDER,
            class: $class,
            command: $context->command,
            dropped: $names->columnProperties->dropped($table, $list),
            file: $context->path . '/' . $class . '.php',
            getSet: $getSet,
            map: true === $mapped ? $final : [],
            names: $final,
            namespace: $namespace,
            note: self::oldFiles($context, $table, $class),
            properties: $columns,
            relations: $relations,
            renamed: $renamed,
            // The tables whose relations use a renamed column, and that this
            // run does not write (decision 6). A table that gives no class has
            // no base to change.
            run: array_values(array_filter(
                array_diff($keys->using($table, self::strings($renamed ?? [])), $context->written),
                static fn (string $other): bool => null !== self::classOrNull($names, $other)
            )),
            schema: $schema,
            source: $names->schemaNames->tableOf($table),
            table: $table
        );
    }

    /**
     * The read phase of one table. It changes no file. The caller boots the
     * project, so that a command that also reads the table boots it one time.
     * make:model and make:scaffold use it.
     */
    public function readTable(
        AdapterInterface $adapter,
        Config $config,
        ?ModuleLocation $module,
        ModelNames $names,
        string $table
    ): ModelPlan {
        // With a list of schemas, the class of a table of another schema
        // needs the names of the other tables (#86).
        if (true === $names->schemaNames->isList()) {
            $names = $names->withTables(array_merge(...TableList::listed($adapter, $names->schemaNames)));
        }

        $class              = $names->tableClasses->classOf($table);
        [$path, $namespace] = ModelReader::folder($config, $module);

        // The columns and the names before the keys: a table that does not
        // exist, a base that crest cannot read, or a column with no usable
        // property name stops the command before crest reads the keys of
        // each table.
        $columns  = ColumnTypes::ofName($adapter, $names->schemaNames, $table);
        $baseFile = ModelReader::baseFile($path, $class);
        $base     = BaseFileParser::read($baseFile);
        $names    = $names->withStored($table, $base->properties, $baseFile);
        $final    = $names->columnProperties->properties($table, ModelReader::strings($columns));
        $keys     = ForeignKeys::read($adapter, $table, $names->schemaNames);

        // The relations need the property names of the related tables.
        [$names] = ModelReader::bases($names, $keys->related($table), $path);

        return $this->read(
            new ModelContext($names, $keys, $path, $namespace, ModelReader::command($module), [$table]),
            $table,
            $class,
            $base,
            $columns,
            $final
        );
    }

    /**
     * A base with a columnMap() needs the placeholders of #53 in the stubs
     * that crest uses. A copy that the project published before #53 does not
     * have them, and crest would write a base with renamed properties and no
     * columnMap() (spec 3.4). A base with setSchema() needs the placeholder of
     * #69: with no setSchema(), the model would read the default schema.
     *
     * @param array<string, string> $placeholders The stub and its placeholder
     */
    private function checkStubs(array $placeholders): void
    {
        $check = new PlaceholderCheck($this->stub);

        foreach ($placeholders as $name => $placeholder) {
            $check->check($name, $placeholder);
        }
    }
}
