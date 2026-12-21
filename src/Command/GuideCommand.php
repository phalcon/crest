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

use Closure;
use Crest\Command\Guide\Menu;
use Crest\Command\Guide\Program;
use Crest\Command\Guide\ProjectTables;
use Crest\Commands;
use Crest\Console\Command\Command;
use Crest\Console\CommandLine;
use Crest\Console\Exceptions\Exception;
use Crest\Console\Input;
use Crest\Console\Interview;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Console\Prompt;
use Crest\Contracts\Command\TakesATable;
use Crest\Creation\ProjectName;
use Crest\HandOff;
use Crest\Project\Config;
use Crest\Project\ProjectLocator;
use Throwable;

use function getenv;
use function is_file;
use function preg_match;
use function sprintf;

/**
 * Asks what the user wants to do, and shows the crest command for it. It
 * runs nothing.
 *
 * Without crest.php, it shows `crest new <name>` or `crest init`: these
 * commands ask their own questions. In a project, it shows a menu of the
 * commands for the flavor, then asks the arguments and the options of the
 * command that the user picks (Interview).
 *
 * Not a ProjectCommand: it also runs without a project.
 */
final class GuideCommand extends Command
{
    private CommandLine $line;

    /**
     * @var Closure(Config): list<string>
     */
    private Closure $tables;

    /**
     * @param CommandLine|null                     $line   The quotes of the shown line. Null for
     *                                                     the quotes of this OS.
     * @param (Closure(Config): list<string>)|null $tables The tables of the project. Null for the
     *                                                     tables of its db service.
     */
    public function __construct(?CommandLine $line = null, ?Closure $tables = null)
    {
        $this->line   = $line ?? new CommandLine();
        $this->tables = $tables ?? ProjectTables::of(...);
    }

    public function define(): Definition
    {
        return Definition::for('guide', 'Ask what you want to do, and show the crest command for it')
            ->help(
                'Asks some questions, then shows the crest command to run. In a folder without crest.php, it shows '
                . 'crest new or crest init. In a project, it shows the commands for the flavor of the project, asks '
                . 'the arguments of the command that you pick, and the options that you want to change. It does not '
                . 'run the command. To show the tables for make:model, make:repository and make:scaffold, it boots '
                . 'the project and reads the database, as make:model does. It needs a terminal: with '
                . '--no-interaction, or without a terminal, it stops.'
            )
            ->example('guide');
    }

    public function handle(Input $input, Output $output): int
    {
        if (false === $output->isInteractive()) {
            throw new Exception('guide asks questions; run it in a terminal, without --no-interaction');
        }

        // The words of the command line, as bin/crest gives them to the kernel.
        /** @var list<string> $argv */
        $argv    = $_SERVER['argv'] ?? [];
        $program = Program::name(getenv(HandOff::VARIABLE), getenv(HandOff::ROOT_VARIABLE), $argv[0] ?? '');
        $config  = Config::find($input->optionStringOrNull('directory'), $input->optionStringOrNull('config'));

        if (null === $config) {
            $this->outside($input, $output, $program);

            return 0;
        }

        $output->line(sprintf('Project: %s (flavor: %s)', $config->root(), $config->flavor()->value));

        $registry = Commands::registry();
        $name     = (new Prompt($output))
            ->select('What do you want to do?', Menu::entries($registry, $config->flavor()));
        $class    = $registry->get($name);

        /** @var Command $command */
        $command = new $class();

        // The only argument of a command with the marker is its table.
        $tables = $command instanceof TakesATable
            ? fn (string $argument): ?array => $this->offered($output, $config)
            : null;
        $tokens = (new Interview($output))->ask($command->define(), $command->rules(), $tables);

        $this->show($output, $config->root(), $program, $name, $tokens);

        return 0;
    }

    /**
     * The tables to offer for the table argument, or null for a question
     * with no list: the tables cannot be read, or there are none.
     *
     * @return non-empty-list<string>|null
     */
    private function offered(Output $output, Config $config): ?array
    {
        try {
            $tables = ($this->tables)($config);
        } catch (Throwable $throwable) {
            $output->error('The tables cannot be read: ' . $throwable->getMessage());

            return null;
        }

        if ([] === $tables) {
            $output->error('The database has no tables.');

            return null;
        }

        return $tables;
    }

    /**
     * A folder without crest.php: `crest new` for a new project, `crest init`
     * for a project that exists.
     */
    private function outside(Input $input, Output $output, string $program): void
    {
        $folder = ProjectLocator::start($input->optionStringOrNull('directory'));
        $answer = $output->choice(
            'A new project or a project that exists?',
            ['new', 'existing'],
            true === is_file($folder . '/composer.json') ? 'existing' : 'new'
        );

        if ('existing' === $answer) {
            $this->show($output, $folder, $program, 'init', []);
            $output->line(sprintf('%s init asks for the values that it cannot find in the project.', $program));

            return;
        }

        $name = $output->ask(
            'Project name',
            '',
            static fn (string $name): ?string => 1 === preg_match(ProjectName::PATTERN, $name)
                ? null
                : sprintf(ProjectName::ERROR, $name)
        );

        $this->show($output, $folder, $program, 'new', [$name]);
        $output->line(
            sprintf('%s new asks for the flavor, the versions, the database and the other values.', $program)
        );
    }

    /**
     * @param list<string> $tokens
     */
    private function show(Output $output, string $folder, string $program, string $command, array $tokens): void
    {
        $output->line();
        $output->line(sprintf('Run this command in %s:', $folder));
        $output->line();
        $output->line('    ' . $this->line->format($program, $command, $tokens));
        $output->line();

        if (false === $this->line->isExact($tokens)) {
            $output->line('A value has a ": check the quotes for your shell.');
        }
    }
}
