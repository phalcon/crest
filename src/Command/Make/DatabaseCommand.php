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
use Crest\Console\Rules\Choices;
use Crest\Console\Rules\Rules;
use Crest\Creation\DatabaseChoice;
use Crest\Creation\DatabaseSetup;
use Crest\Flavor\Flavor;

use function array_diff;
use function array_values;

/**
 * Adds a database to a project that exists (#95), as `crest new --database`
 * does for a new project. DatabaseSetup does the work: `crest init
 * --database` uses it too.
 */
final class DatabaseCommand extends ProjectCommand
{
    public function define(): Definition
    {
        return Definition::for('make:database', 'Add a database to the project')
            ->argument('driver', true, 'The database')
            // No declared default: resolveOptions() supplies false for a flag.
            ->option('force', 'Overwrite an existing DbProvider')
            ->help(
                'Adds a database to a project that exists. It writes the new files, for example DbProvider, and '
                . 'prints the lines to add to the files that exist. For a project with no crest.php, use init '
                . '--database.'
            )
            ->example('make:database mysql')
            ->example('make:database sqlite --force', 'overwrite DbProvider');
    }

    public function handle(Input $input, Output $output): int
    {
        $database = DatabaseChoice::select($input->argumentString('driver'));
        $config   = $this->config($input);
        $setup    = new DatabaseSetup($config, $this->stub($config));

        // The boot check is for the project command only (#97): init runs
        // before the project has its autoloader.
        $setup->checkContainer();
        $setup->add($database, $output, true === $input->option('force'));

        return 0;
    }

    public function rules(): Rules
    {
        $drivers = array_values(array_diff(DatabaseChoice::names(), [DatabaseChoice::NONE->value]));

        return new Rules(Choices::argument('driver', $drivers));
    }

    protected function flavors(): array
    {
        // A DbProvider for each flavor, as `crest new --database`.
        return [Flavor::ADR, Flavor::CLI, Flavor::MICRO, Flavor::MVC];
    }
}
