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
use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Console\Rules\Choices;
use Crest\Console\Rules\Rules;
use Crest\Contracts\Process\Runner;
use Crest\Creation\DatabaseChoice;
use Crest\Creation\NewReport;
use Crest\Creation\PostCreateSteps;
use Crest\Creation\ProjectFiles;
use Crest\Creation\ProjectName;
use Crest\Creation\ProjectQuestions;
use Crest\Creation\Questions;
use Crest\Creation\Skeletons;
use Crest\Flavor\Flavors;
use Crest\Paths;
use Crest\Process\ShellRunner;
use Crest\Stub\Stub;

use function array_keys;
use function implode;
use function sprintf;

/**
 * Creates a new project from stubs. The parts of each flavor - its files, its
 * values and its first artifacts - are in its skeleton
 * (Crest\Contracts\Creation\Skeleton).
 *
 * This command runs where no project exists yet: no crest.php, no
 * composer.json, no vendor/. Thus it extends the console Command, not
 * ProjectCommand. It gets its values from its arguments. When an option is
 * not given, it asks the question, through the code that `crest init` uses.
 * A run without interaction takes the default of the option. It writes
 * crest.php, and reads back only its `new` key.
 *
 * By default, it runs nothing: no composer, no docker, no network. The `new`
 * key of crest.php can list commands that it runs after it writes the files
 * (Steps). It checks all its input before it writes the first file, also the
 * published project stubs: a copy without a placeholder that the project
 * needs stops it (ProjectFiles). The `new` key is the exception: it
 * reads the key from the crest.php that it writes, so it checks the key after
 * the write. Only a write error, for example a full disk, can stop it after
 * it has written some of the files.
 */
final class NewCommand extends Command
{
    private readonly Runner $runner;

    /**
     * The default lets the kernel's `new $class()` work. A test gives a fake
     * runner, and checks the exact argv.
     */
    public function __construct(?Runner $runner = null)
    {
        $this->runner = $runner ?? new ShellRunner();
    }

    public function define(): Definition
    {
        $phalcon = [];
        foreach (ProjectFiles::PHALCON as $version => [$package, $constraint]) {
            $phalcon[] = sprintf('%s (%s %s)', $version, $package, $constraint);
        }

        return Definition::for('new', 'Create an ADR, CLI, Micro or MVC project')
            ->argument('name', true, 'Project directory, e.g. my-app')
            ->option('flavor=s', 'Flavor: ' . Choices::listed(Skeletons::flavors()), Flavors::DEFAULT->value)
            ->option(
                'template-engine=s',
                'The view engine of an MVC project: phtml, volt, or none for no views. An ADR or a CLI project '
                . 'has no views, so new stops when you give it. Default: phtml'
            )
            ->option('namespace=s', 'Root namespace for the generated code', 'App')
            ->option('php=s', 'PHP version for composer.json and the Dockerfile, major.minor, 8.2 or later', '8.4')
            ->option('phalcon=s', 'Phalcon: ' . implode(' or ', $phalcon), 'v5')
            ->option(
                'runtime=s',
                'Where the project commands run (the runtime key of crest.php). Default: docker'
            )
            ->option('service=s', 'The docker compose service, for docker. Default: app')
            ->option('database=s', 'The database', 'none')
            ->option(
                'camel-case',
                'MVC, CLI and Micro: property names in camelCase (models.camelCase of crest.php)'
            )
            ->option(
                'get-set',
                'MVC, CLI and Micro: protected properties with a getter and a setter (models.getSet of crest.php)'
            )
            ->option('force', 'Write into a directory that is not empty, and overwrite files with the same names')
            ->help(
                'Creates an MVC, ADR, CLI or Micro project in the folder <name> of the working directory, or in '
                . '--directory. '
                . 'In a terminal, it asks for each value that no option gives; --no-interaction takes the defaults.'
                . "\n\n"
                . 'By default, new runs nothing: no composer, no docker, no network. It writes the files and prints '
                . 'the next steps.'
            )
            ->example('new my-app', 'an MVC project')
            ->example('new my-app --flavor=adr')
            ->example('new my-app --flavor=cli')
            ->example('new my-app --flavor=micro')
            ->example('new my-app --phalcon=v6 --runtime=host', 'Phalcon v6, with the PHP of the host');
    }

    public function handle(Input $input, Output $output): int
    {
        $name   = ProjectName::check($input->argumentString('name'));
        $parent = ProjectName::parent($input);
        $target = $parent . '/' . $name;

        // Before the questions: a refused target asks nothing.
        ProjectFiles::guard($target, true === $input->option('force'));

        $questions = new ProjectQuestions($input, $output);
        $answers   = $questions->answers($name);
        $camelCase = $questions->camelCase($answers);
        $getSet    = $questions->getSet($answers);

        // After the questions, and before the first write.
        $answers->database->checkService($answers->runtime);

        // Overrides come from the directory that the project goes into. A
        // team that publishes the project stubs there gets its own
        // conventions in each project that it creates there.
        $stub  = new Stub(Paths::stubs(), $answers->flavor->value, $parent);
        $files = new ProjectFiles($answers, $stub, $target);

        $files->write($files->settings($camelCase, $getSet), $camelCase, $getSet);

        $shown = '' === $input->optionString('directory') ? $name : $target;

        NewReport::created($output, $shown);

        $post  = new PostCreateSteps($this->runner);
        $steps = $post->steps($target, $shown, $stub, $answers->flavor->value);

        if ([] === $steps) {
            NewReport::next(
                $output,
                $shown,
                Skeletons::for($answers->flavor->value),
                $answers->database,
                $answers->runtime->service
            );

            return 0;
        }

        return $post->run($output, $steps, $target, $shown);
    }

    public function rules(): Rules
    {
        return new Rules(
            Choices::option('flavor', Skeletons::flavors()),
            Choices::option('phalcon', array_keys(ProjectFiles::PHALCON)),
            Choices::option('runtime', Questions::RUNTIMES),
            Choices::option('database', DatabaseChoice::names())
        );
    }
}
