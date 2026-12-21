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

namespace Crest\Command\Make;

use Crest\Command\ProjectCommand;
use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Console\Rules\Excludes;
use Crest\Console\Rules\Needs;
use Crest\Console\Rules\OneOf;
use Crest\Console\Rules\Rules;
use Crest\Contracts\Command\TakesATable;
use Crest\Contracts\Database\Exceptions\DatabaseThrowable;
use Crest\Contracts\Generator\Model\Exceptions\ModelThrowable;
use Crest\Contracts\Stub\Exceptions\StubThrowable;
use Crest\Database\ColumnTypes;
use Crest\Database\Database;
use Crest\Database\ForeignKeys;
use Crest\Database\TableList;
use Crest\Flavor\Flavor;
use Crest\Generator\Model\BaseFile;
use Crest\Generator\Model\BaseFileParser;
use Crest\Generator\Model\Exceptions\ExcludeWithoutTable;
use Crest\Generator\Model\ModelContext;
use Crest\Generator\Model\ModelFragments;
use Crest\Generator\Model\ModelNames;
use Crest\Generator\Model\ModelPlan;
use Crest\Generator\Model\ModelReader;
use Crest\Generator\Model\ModelReport;
use Crest\Generator\Model\ModelTables;
use Crest\Generator\Model\ModelWriter;
use Crest\Generator\Model\ModuleLocation;
use Crest\Generator\Model\PropertyOption;
use Crest\Project\Config;
use Crest\Stub\Outcome;
use Phalcon\Db\Adapter\AdapterInterface;

use function array_map;
use function array_merge;
use function count;
use function explode;
use function implode;
use function in_array;
use function sprintf;
use function trim;

/**
 * Generates an MVC model from a database table, with the Generation Gap
 * pattern (#46).
 *
 * crest reads the table through the `db` service of the project
 * (Database::adapter()), so crest and the model read the same database. The
 * base that crest owns (<Class>Base in the Base subfolder of the folder of the
 * models) has a typed nullable property for each column, the name of the
 * table, and the relations from the foreign keys (ModelRelations, #51). Each
 * relation has a RelationAlias attribute on the base, and the developer can
 * change its alias there (RelationAliases). crest writes the base again when
 * the table or its keys change (ArtifactWriter::renderOwned()). The model
 * extends the base, and crest writes it one time (ArtifactWriter::renderOnce()).
 * So another run brings the model up to date with its table, and the code of
 * the developer does not change.
 *
 * The names (#53) come from ModelNames: the class of a table from
 * models.classes in crest.php, and the property of a column from --property,
 * a PropertyName attribute on the base, or models.camelCase. A property that
 * does not have the name of its column gives a columnMap() in the base. When
 * a property name changes, crest says so, and names the tables whose
 * relations use it. When a line of models.classes gives a table a new class,
 * the old model and base stay, and crest names them in a Note line (#71).
 *
 * The work for one table has two phases. The read phase reads the columns,
 * the base, the names and the relations, and changes no file. The write phase
 * writes the base and the model. --all (#52) writes each table of
 * ModelTables, and reads the foreign keys and the bases one time for the run.
 * A crest error in the read phase fails only its table: crest prints the
 * reason, goes to the next table, and lists the failed tables in the summary.
 * make:scaffold runs the two phases of one table through readTable() and
 * writeTable() (#56).
 *
 * With --module (#55), the models and their bases go into the Models folder
 * of the module, in its namespace (ModuleLocation), and the relations name
 * models in the same module. The lines that tell the developer to run
 * make:model again name the option too.
 *
 * With models.schema (#69), crest reads the tables, the columns and the keys
 * of that schema, and the base calls setSchema(). With a list of schemas
 * (#86), crest reads each schema of the list, the first is the default, and
 * a table of another schema is <schema>.<table>. A key to a table of a
 * schema that is not in the key gives a Skipped line. SQLite has no schemas,
 * so there the key stops the command after the boot.
 *
 * Not NamedArtifactCommand: the argument is a table, there is no suffix, and
 * there is no guidance.
 */
final class ModelCommand extends ProjectCommand implements TakesATable
{
    // crest reads relations only from foreign keys, so `crest list` says so.
    private const DESCRIPTION = 'Create an MVC model from a database table, or from each table with --all '
        . '(relations come only from foreign keys)';

    private const KEPT = 'pass --force to replace it';

    public function define(): Definition
    {
        return Definition::for('make:model', self::DESCRIPTION)
            ->argument('table', false, 'Table name, e.g. users')
            // No declared default: resolveOptions() supplies false for a flag.
            ->option('all', 'Create a model for each table of the database')
            ->option('exclude=s', 'The tables to skip, separated by commas')
            ->option('force', 'Overwrite an existing model')
            ->option('module=s', 'Write the models into a module, e.g. admin')
            ->option('property=s', 'Property names, as column=name, separated by commas')
            ->option('views', 'Also create a model for each view')
            ->help(
                'Reads a table from the database of the project, and writes an MVC model and the base class that it '
                . 'extends. Relations come only from FOREIGN KEY constraints.'
                . "\n\n"
                . 'This command boots the project: it reads the db service through the front controller that the '
                . 'bootstrap key of crest.php names.'
            )
            ->example('make:model users')
            ->example('make:model --all --exclude=migrations', 'all the tables but migrations')
            ->example('make:model users --property=first_name=firstName');
    }

    public function handle(Input $input, Output $output): int
    {
        $table    = $input->argumentString('table');
        $all      = true === $input->option('all');
        $exclude  = $input->optionStringOrNull('exclude');
        $property = $input->optionStringOrNull('property');
        $views    = true === $input->option('views');

        // This check reads only the command line, so it comes first. The
        // rules of the command check the rest before handle().
        $excluded = null === $exclude
            ? []
            : array_map(static fn (string $name): string => trim($name), explode(',', $exclude));

        if (true === in_array('', $excluded, true)) {
            throw new ExcludeWithoutTable();
        }

        $given  = null === $property ? [] : PropertyOption::parse($property);
        $config = $this->config($input);
        // The module reads only files, so it comes before crest boots the
        // project (#55).
        $value  = $input->optionStringOrNull('module');
        $module = null === $value ? null : ModuleLocation::existing($config, $value);
        // The models key of crest.php, before crest boots the project (#53).
        $names = ModelNames::of($config->models());
        $force = true === $input->option('force');

        // A schema that models.schema does not have stops before the boot,
        // and <default>.<table> is the table (#86).
        $table = $names->schemaNames->nameOf($table);

        if (true === $all) {
            return $this->all($config, $module, $names, $excluded, $force, $views, $output);
        }

        $this->one($config, $module, $names->withGiven($table, $given), $table, $force, $output);

        return 0;
    }

    /**
     * The read phase of one table. It changes no file. The caller boots the
     * project, so that a command that also reads the table boots it one time.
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

        return (new ModelReader($this->stub($config)))->read(
            new ModelContext($names, $keys, $path, $namespace, ModelReader::command($module), [$table]),
            $table,
            $class,
            $base,
            $columns,
            $final
        );
    }

    public function rules(): Rules
    {
        return new Rules(
            new OneOf('table', 'all'),
            new Needs('exclude', 'all'),
            new Needs('views', 'all'),
            new Excludes('property', 'all')
        );
    }

    /**
     * The write phase of one table: the base, its lines, and the model. The
     * lines are the lines of make:model <table>.
     *
     * @param string $kept The end of the line for a model that exists
     */
    public function writeTable(
        Config $config,
        ModelPlan $plan,
        bool $force,
        Output $output,
        string $kept = self::KEPT
    ): Outcome {
        $writer = new ModelWriter($this->writer($config), new ModelFragments($this->stub($config)));

        // The base first: a model never exists without its base.
        $this->reportOwned($output, $writer->base($plan), $plan->baseFile);

        foreach (ModelReport::baseLines($plan) as $line) {
            $output->line($line);
        }

        $outcome = $writer->model($plan, $force);

        if (Outcome::Kept === $outcome) {
            $output->line(sprintf('Kept %s: it exists; %s', $plan->file, $kept));
        } else {
            $output->success(sprintf('Created %s', $plan->file));
        }

        // The old files of the table stay: the developer moves the code and
        // deletes them (#71).
        if (null !== $plan->note) {
            $output->line($plan->note);
        }

        return $outcome;
    }

    protected function flavors(): array
    {
        // MVC only: an ADR project uses repositories, not Active Record models.
        return [Flavor::MVC];
    }

    /**
     * make:model --all (#52, spec 3.4). A crest error in the read phase fails
     * only its table. An error in the write phase, or an error that is not a
     * crest error, is not about one table, so it stops the run.
     *
     * The Failed lines go to stdout with the other lines. With no terminal
     * (docker compose exec -T, a pipe), stdout and stderr are two streams, and
     * their lines can come in the wrong order.
     *
     * @param list<string> $exclude The names of --exclude, without spaces
     * @param bool         $views   --views: the views get models too (#88)
     */
    private function all(
        Config $config,
        ?ModuleLocation $module,
        ModelNames $names,
        array $exclude,
        bool $force,
        bool $views,
        Output $output
    ): int {
        [$path, $namespace] = ModelReader::folder($config, $module);
        $adapter            = Database::adapter($config);

        $names->schemaNames->checkSchema($adapter);

        $tables = ModelTables::of($adapter, $exclude, $names, $views);

        foreach ($tables->notes as $note) {
            $output->line($note);
        }

        if ([] === $tables->names()) {
            $output->line(match (true) {
                null === $names->schemaNames->schema() => 'No tables to write.',
                $names->schemaNames->isList()          => sprintf(
                    'No tables to write in the schemas %s.',
                    implode(
                        ', ',
                        array_map(
                            static fn (string $schema): string => "'" . $schema . "'",
                            $names->schemaNames->schemas()
                        )
                    )
                ),
                default                   => sprintf(
                    "No tables to write in the schema '%s'.",
                    $names->schemaNames->schema()
                ),
            });

            return 0;
        }

        $keys            = ForeignKeys::read($adapter, '', $names->schemaNames);
        [$names, $bases] = ModelReader::bases($names->withTables($keys->tables()), $keys->tables(), $path);
        $context         = new ModelContext(
            $names,
            $keys,
            $path,
            $namespace,
            ModelReader::command($module),
            ModelReader::strings($tables->classes)
        );
        $reader          = new ModelReader($this->stub($config));
        $created         = 0;
        $failed          = [];

        foreach ($tables->names() as $index => $table) {
            if (0 < $index) {
                $output->line();
            }

            $output->line('Table ' . $table);

            if (true === isset($tables->failed[$table])) {
                $failed[$table] = $tables->failed[$table];
                $output->line('Failed: ' . $failed[$table]);

                continue;
            }

            try {
                $base = $bases[$table];

                // A base that crest cannot read fails its table.
                if (false === $base instanceof BaseFile) {
                    throw $base;
                }

                $columns = ColumnTypes::ofName($adapter, $names->schemaNames, $table);
                $plan    = $reader->read(
                    $context,
                    $table,
                    $tables->classes[$table],
                    $base,
                    $columns,
                    $names->columnProperties->properties($table, ModelReader::strings($columns))
                );
            } catch (DatabaseThrowable | ModelThrowable | StubThrowable $exception) {
                // read() checks the placeholders of the stubs: a stub error
                // fails its table too.
                $failed[$table] = $exception->getMessage();
                $output->line('Failed: ' . $failed[$table]);

                continue;
            }

            if (Outcome::Kept !== $this->writeTable($config, $plan, $force, $output)) {
                $created++;
            }
        }

        foreach (ModelReport::summary(count($tables->names()), $created, $failed) as $line) {
            $output->line($line);
        }

        return [] === $failed ? 0 : 1;
    }

    /**
     * make:model <table>: the output of #50 to #52, with the names of #53.
     * Each error stops the command.
     */
    private function one(
        Config $config,
        ?ModuleLocation $module,
        ModelNames $names,
        string $table,
        bool $force,
        Output $output
    ): void {
        // These checks do not boot the project, so they come first: a table
        // that gives no class, or a `model` path that no psr-4 entry covers,
        // stops the command before crest boots the project. With --module,
        // ModuleLocation::existing() did the psr-4 check of the module.
        $names->tableClasses->classOf($table);
        ModelReader::folder($config, $module);

        $adapter = Database::adapter($config);

        $names->schemaNames->checkSchema($adapter);

        $this->writeTable($config, $this->readTable($adapter, $config, $module, $names, $table), $force, $output);
    }
}
