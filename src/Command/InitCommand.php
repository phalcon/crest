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

namespace Crest\Command;

use Crest\Console\Command\Command;
use Crest\Console\Exceptions\Exception;
use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Console\Rules\Choices;
use Crest\Console\Rules\Rules;
use Crest\Contracts\Flavor\HasModels;
use Crest\Creation\DatabaseChoice;
use Crest\Creation\DatabaseSetup;
use Crest\Creation\Questions;
use Crest\Creation\Settings;
use Crest\Creation\Skeletons;
use Crest\Creation\Survey;
use Crest\Creation\TemplateEngines;
use Crest\Flavor\Flavor;
use Crest\Flavor\Flavors;
use Crest\Identity\Tool;
use Crest\Paths;
use Crest\Project\Config;
use Crest\Project\Manifest;
use Crest\Project\ProjectLocator;
use Crest\Project\Psr4Map;
use Crest\Stub\ArtifactWriter;
use Crest\Stub\Stub;

use function array_map;
use function glob;
use function is_file;
use function sprintf;

/**
 * Writes crest.php for a project that has none, for example a project that
 * moves from devtools (D07). It proposes the values that it finds in the
 * project, asks the questions, and writes the file through the stub of
 * `crest new`.
 *
 * A host command: the crest that the user typed runs it, because the project
 * has no crest.php yet, and maybe no vendor/.
 */
final class InitCommand extends Command
{
    /**
     * Volt when the views folder, or a folder in it, has a .volt file (#85).
     * Else null: no templateEngine key, which is phtml. A project with no
     * views folder gets null.
     */
    private static function engine(string $root, false | string $views): ?string
    {
        if (false === $views) {
            return null;
        }

        $folder = $root . '/' . $views;
        $files  = [...(glob($folder . '/*.volt') ?: []), ...(glob($folder . '/*/*.volt') ?: [])];

        return [] === $files ? null : TemplateEngines::VOLT;
    }

    public function define(): Definition
    {
        return Definition::for('init', 'Write crest.php for an existing project')
            ->option('flavor=s', 'The flavor of the project. Default: what init finds')
            ->option('database=s', 'Add a database. Default: none')
            ->option('force', 'Overwrite an existing crest.php, and DbProvider with --database')
            ->help(
                'Writes crest.php for a project that exists. The project needs a psr-4 entry in composer.json.'
                . "\n\n"
                . 'It asks for the namespace, the flavor, the front controller, the folders, the runtime and the '
                . 'database, and proposes a value that it finds in the project. --no-interaction accepts all the '
                . 'proposals.'
            )
            ->example('init')
            ->example('init --database=mysql', 'also add a MySQL database')
            ->example('init --flavor=adr --force', 'overwrite crest.php');
    }

    public function handle(Input $input, Output $output): int
    {
        $root  = $this->root($input);
        $file  = $root . '/' . ProjectLocator::FILENAME;
        $force = true === $input->option('force');

        if (true === is_file($file) && false === $force) {
            throw new Exception(sprintf('%s exists; pass --force to overwrite', $file));
        }

        // Before the questions: a refused flavor or database asks nothing.
        $given    = $input->optionStringOrNull('flavor');
        $chosen   = null === $given ? null : Skeletons::for($given)->flavor();
        $driver   = $input->optionStringOrNull('database');
        $selected = null === $driver ? null : DatabaseChoice::select($driver);

        $flavors   = array_map(Flavor::from(...), Skeletons::flavors());
        $proposal  = Survey::settings($root, $flavors);
        $namespace = Questions::namespace($output, $proposal->namespace, $root);
        $folder    = Psr4Map::of($root)->folderOf($namespace);

        // The proposals follow the namespace answer: the flavor, the front
        // controller and the paths come from its folder.
        $flavor = $chosen ?? Flavor::from(
            $output->choice('Flavor', Skeletons::flavors(), Survey::flavor($root, $folder, $flavors)->value)
        );

        $bootstrap = Questions::bootstrap($output, Survey::bootstrap($root, $namespace, $folder));
        $paths     = [];

        foreach (Survey::paths($root, $folder, $flavor) as $key => $path) {
            $paths[$key] = Questions::path($output, $root, $key, $path);
        }

        $runtime = Questions::runtime($output, $proposal->runtime);
        // The database comes last, as in `crest new` (#95).
        $database = $selected ?? DatabaseChoice::select(
            $output->choice('Database', DatabaseChoice::names(), DatabaseChoice::NONE->value)
        );

        // Before the first write: thus a run that stops changes nothing.
        if (DatabaseChoice::NONE !== $database) {
            $database->checkService($runtime);
            DatabaseSetup::guard($root . '/' . $paths['provider'], $force);
        }

        $settings = new Settings(
            $flavor,
            $namespace,
            $bootstrap,
            $paths,
            $runtime,
            // An existing MVC project has models: false keeps their property
            // names. ADR and CLI get no models key. With no getSet answer,
            // Settings writes getSet false, which keeps the public properties
            // (#70).
            Flavors::of($flavor) instanceof HasModels ? false : null,
            engine: self::engine($root, $paths['views'] ?? false)
        );

        // The lookup uses the flavor: a copy in the mvc/ folder of the
        // project wins for an MVC project, as for `crest new`.
        $stub = new Stub(Paths::stubs(), $flavor->value, $root);

        ArtifactWriter::write(
            $file,
            $stub->render(Stub::PROJECT_PREFIX . 'config', $settings->replacements())
        );

        $output->success(sprintf('Created %s', $file));

        if (false === Manifest::requires($root, Tool::PACKAGE)) {
            $output->line('Next: ' . $runtime->command('composer require --dev ' . Tool::PACKAGE));
        }

        // make:database does the same from crest.php (#95). The flavor of the
        // stubs is the flavor of crest.php: a project copy of the config stub
        // can fix another one.
        if (DatabaseChoice::NONE !== $database) {
            $config = Config::discover($root);

            (new DatabaseSetup($config, new Stub(Paths::stubs(), $config->flavor()->value, $root)))
                ->add($database, $output, $force);
        }

        return 0;
    }

    public function rules(): Rules
    {
        return new Rules(
            Choices::option('flavor', Skeletons::flavors()),
            Choices::option('database', DatabaseChoice::names())
        );
    }

    /**
     * The nearest folder with a composer.json, from --directory or the
     * working directory. ProjectLocator::start() resolves the directory, so a
     * relative or missing directory cannot lead to another project.
     */
    private function root(Input $input): string
    {
        return ProjectLocator::project(ProjectLocator::start($input->optionStringOrNull('directory')))
            ?? throw new Exception('no composer.json found; crest init needs a composer project');
    }
}
