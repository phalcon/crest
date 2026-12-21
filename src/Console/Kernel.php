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
use Crest\Console\Parsing\Binder;
use Throwable;

use function array_search;
use function array_slice;
use function in_array;
use function str_starts_with;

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
    private string $name;

    private Output $output;

    private string $package;

    private Registry $registry;

    /**
     * @param string   $name     Tool name used in errors, banner and usage.
     * @param Registry $registry Seeded by the owning tool; never defaulted.
     * @param string   $package  Composer package name, for --version.
     * @param Output   $output   The streams of the run. The caller makes it,
     *                           and can give it an alias (Output::alias()).
     */
    public function __construct(string $name, Registry $registry, string $package, Output $output)
    {
        $this->name     = $name;
        $this->registry = $registry;
        $this->package  = $package;
        $this->output   = $output;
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
     * @param list<string> $argv
     */
    public function handle(array $argv): int
    {
        $tokens = array_slice($argv, 1);

        if (true === in_array($tokens[0] ?? null, GlobalOptions::VERSION, true)) {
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
        } catch (Throwable $throwable) {
            // Each error, of the tool or not, is one clean line.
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
        (new UsageRenderer($this->output))->commandTable(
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

        $definition = $command->define()->merge(GlobalOptions::globals());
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
            (new UsageRenderer($this->output))
                ->usage($this->name, $definition, $this->registry->aliasesOf($name), [...$lines, ...$notes]);

            return 0;
        }

        $bound = $rules->apply($definition, (new Binder($definition))->bind($tokens));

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
