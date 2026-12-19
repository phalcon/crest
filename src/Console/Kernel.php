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

namespace Crest\Console;

use Crest\Console\Command\Command;
use Crest\Console\Exceptions\Exception;
use Crest\Console\Parsing\Definition;
use Crest\Console\Parsing\Exceptions\Exception as ParsingException;
use Throwable;

use function array_search;
use function array_slice;
use function in_array;
use function str_starts_with;

use const STDERR;
use const STDIN;
use const STDOUT;

/**
 * Resolves argv to a command, merges the global options into its definition,
 * binds, runs, and turns console exceptions into clean stderr lines.
 *
 * With no command, it runs the default command of the registry with all the
 * tokens. Without a default, it prints its own listing.
 *
 * Owns no identity: the tool's name, its package and its command set are
 * supplied by the caller.
 */
final class Kernel
{
    /**
     * The flags that print the version.
     */
    public const VERSION = ['--version', '-V'];

    /**
     * The description of the version flags in a reference of the options.
     */
    public const VERSION_DESCRIPTION = 'Show the version';

    private string $name;

    private Output $output;

    private string $package;

    private Registry $registry;

    /**
     * @param string    $name        Tool name used in errors, banner and usage.
     * @param Registry  $registry    Seeded by the owning tool; never defaulted.
     * @param string    $package     Composer package name, for --version.
     * @param resource  $stdout
     * @param resource  $stderr
     * @param resource  $stdin
     * @param bool|null $interactive Null asks questions only when stdin is a
     *                               terminal.
     */
    public function __construct(
        string $name,
        Registry $registry,
        string $package,
        $stdout = STDOUT,
        $stderr = STDERR,
        ?bool $decorated = null,
        $stdin = STDIN,
        ?bool $interactive = null,
    ) {
        $this->name     = $name;
        $this->registry = $registry;
        $this->package  = $package;
        $this->output   = new Output($stdout, $stderr, $decorated, $stdin, $interactive);
    }

    /**
     * The command that the tokens name: the first token, when it is not an
     * option. Null for the listing (no token, or an option first) and for
     * the version.
     *
     * @param list<string> $tokens The arguments after the program name.
     */
    public static function command(array $tokens): ?string
    {
        $first = $tokens[0] ?? null;

        return null === $first || true === str_starts_with($first, '-') ? null : $first;
    }

    /**
     * The options every command gets for free.
     */
    public static function globals(): Definition
    {
        return self::paths()
            ->option('trace', 'Show the full exception trace')
            ->option('help|h', 'Show this help')
            ->option('quiet|q', 'Suppress non-essential output')
            ->option('no-interaction|n', 'Ask no questions; use the default answers');
    }

    /**
     * The global options that hold host paths. A caller that passes a call
     * to another process reads them with Definition::extract().
     */
    public static function paths(): Definition
    {
        return Definition::for('')
            ->option('config=s', 'Path to the project configuration file')
            ->option('directory=s', 'Directory to use instead of the working directory');
    }

    /**
     * Shows the folder $from as $to in the output (Output::alias()).
     *
     * @internal Only the tool itself uses it.
     */
    public function alias(string $from, string $to): void
    {
        $this->output->alias($from, $to);
    }

    /**
     * @param list<string> $argv
     */
    public function handle(array $argv): int
    {
        $tokens = array_slice($argv, 1);

        if (true === in_array($tokens[0] ?? null, self::VERSION, true)) {
            $this->output->banner($this->name . ' ' . $this->version());

            return 0;
        }

        $command = self::command($tokens);
        $rest    = array_slice($tokens, 1);

        // No command: the tool can name one for this case. It gets all the
        // tokens, so that its options work, for example --directory.
        if (null === $command) {
            $command = $this->registry->defaultName();
            $rest    = $tokens;
        }

        if (null === $command) {
            $this->listCommands();

            return 0;
        }

        $trace = in_array('--trace', $this->beforeLiteral($tokens), true);

        try {
            return $this->run($command, $rest);
        } catch (Exception | ParsingException $exception) {
            // Both clusters throw their own type; both are user-facing errors,
            // not bugs, so both render as one clean line.
            $this->output->error($this->name . ': ' . $exception->getMessage());

            if (true === $trace) {
                $this->output->error($exception->getTraceAsString());
            }

            return 1;
        } catch (Throwable $throwable) {
            $this->output->error($this->name . ': ' . $throwable->getMessage());

            if (true === $trace) {
                $this->output->error($throwable->getTraceAsString());
            }

            return 1;
        }
    }

    /**
     * Tokens up to the first `--`. Everything after it is literal, so a route
     * path of `--help` must not be mistaken for a request for usage.
     *
     * @param list<string> $tokens
     *
     * @return list<string>
     */
    private function beforeLiteral(array $tokens): array
    {
        $position = array_search('--', $tokens, true);

        return false === $position ? $tokens : array_slice($tokens, 0, $position);
    }

    private function listCommands(): void
    {
        $this->output->commandTable(
            $this->name . ' ' . $this->version(),
            $this->registry->descriptions()
        );
    }

    /**
     * @param list<string> $tokens
     */
    private function run(string $name, array $tokens): int
    {
        $class = $this->registry->get($name);

        /** @var Command $command */
        $command = new $class();

        $definition = $command->define()->merge(self::globals());
        $flags      = $this->beforeLiteral($tokens);
        $rules      = $command->rules();

        if (true === in_array('--help', $flags, true) || true === in_array('-h', $flags, true)) {
            $lines = $rules->lines();
            $notes = $command->notes();

            // An empty line separates the rules from the notes.
            if ([] !== $lines && [] !== $notes) {
                $lines[] = '';
            }

            // The registry resolves $name: through an alias, the help shows
            // the aliases of the command.
            $this->output->usage($this->name, $definition, $this->registry->aliasesOf($name), [...$lines, ...$notes]);

            return 0;
        }

        $bound = $rules->apply($definition, $definition->bind($tokens));

        if (true === $bound->option('no-interaction')) {
            $this->output->disableInteraction();
        }

        return $command->handle(new Input($name, $bound), $this->output);
    }

    private function version(): string
    {
        return PackageVersion::of($this->package);
    }
}
