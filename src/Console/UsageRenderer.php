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

use Crest\Console\Parsing\Definition;
use Crest\Console\Parsing\Option;
use Crest\Console\Parsing\OptionMode;

use function implode;
use function is_bool;
use function is_scalar;
use function rtrim;

use const PHP_EOL;

/**
 * The help of the tool: the usage block of one command, and the listing of
 * the commands. Presentation lives here rather than on Definition so the
 * schema stays a pure data structure. It writes through the Output.
 *
 * @internal Only the tool itself uses it. A command does not.
 */
final class UsageRenderer
{
    public function __construct(private readonly Output $output)
    {
    }

    /**
     * The description of an option, then its default. Only a default that is
     * a string that is not empty, an int or a float shows. A full stop at the
     * end of the description is not written two times.
     */
    public static function describe(Option $option): string
    {
        $value = $option->default;

        if (true === is_bool($value) || false === is_scalar($value) || '' === $value) {
            return $option->description;
        }

        $default = 'Default: ' . $value;

        return '' === $option->description ? $default : rtrim($option->description, '.') . '. ' . $default;
    }

    /**
     * The long name of an option and the marker of its value, without the
     * short name: `--force`, `--exclude=<value>`, `--output[=<value>]` or
     * `--fields=<value,...>`.
     */
    public static function flag(Option $option): string
    {
        return '--' . $option->name . match ($option->mode) {
            OptionMode::None     => '',
            OptionMode::Required => '=<value>',
            OptionMode::Optional => '[=<value>]',
            OptionMode::List     => '=<value,...>',
        };
    }

    /**
     * The usage line without its prefix: the tool, the command, the
     * arguments, and `[options]` when the command has options.
     */
    public static function synopsis(string $tool, Definition $definition): string
    {
        $line = $tool . ' ' . $definition->getName();

        foreach ($definition->getArguments() as $argument) {
            $line .= true === $argument->required
                ? ' <' . $argument->name . '>'
                : ' [' . $argument->name . ']';
        }

        if ([] !== $definition->getOptions()) {
            $line .= ' [options]';
        }

        return $line;
    }

    /**
     * The command listing: banner, blank line, one row per command.
     *
     * Presentation only - the caller supplies the descriptions, so this class
     * stays unaware of how a registry answers. Shared because the kernel prints
     * this listing when invoked with no arguments and an addressable `list`
     * command prints the same thing, and two copies of the layout had to be
     * kept in agreement by hand.
     *
     * @param array<string, string> $descriptions Command name => description.
     */
    public function commandTable(string $banner, array $descriptions): void
    {
        $rows = [];
        foreach ($descriptions as $name => $description) {
            $rows[] = [$name, $description];
        }

        $this->output->banner($banner);
        $this->output->line();
        $this->output->table(['COMMAND', 'DESCRIPTION'], $rows);
    }

    /**
     * Renders a command's usage block from its definition.
     *
     * The blocks: the description, the usage line, the help text, the
     * arguments, the options, the examples, then the aliases and the notes. A
     * block with no content does not show.
     *
     * @param list<string> $aliases The other names of the command.
     * @param list<string> $notes   Lines that the tool adds at the end.
     */
    public function usage(string $tool, Definition $definition, array $aliases = [], array $notes = []): void
    {
        if ('' !== $definition->getDescription()) {
            $this->output->line($definition->getDescription());
            $this->output->line();
        }

        $this->output->line('Usage: ' . self::synopsis($tool, $definition));

        if ('' !== $definition->getHelp()) {
            $this->output->line();
            $this->output->line($definition->getHelp());
        }

        $rows = [];
        foreach ($definition->getArguments() as $argument) {
            $rows[] = ['  ' . $argument->name, $argument->description];
        }

        $this->block('Arguments:', $rows);

        $rows = [];
        foreach ($definition->getOptions() as $option) {
            $flag = '  ' . self::flag($option);

            if (null !== $option->short) {
                $flag .= ', -' . $option->short;
            }

            $rows[] = [$flag, self::describe($option)];
        }

        $this->block('Options:', $rows);

        $rows = [];
        foreach ($definition->getExamples() as $example) {
            $rows[] = [
                '  ' . $tool . ' ' . $example->line,
                '' === $example->comment ? '' : '# ' . $example->comment,
            ];
        }

        $this->block('Examples:', $rows);

        if ([] !== $aliases) {
            $notes = ['Aliases: ' . implode(', ', $aliases), ...$notes];
        }

        if ([] !== $notes) {
            $this->output->line();
            $this->output->line(implode(PHP_EOL, $notes));
        }
    }

    /**
     * One titled block of usage(), after an empty line. No rows: no block.
     *
     * @param list<list<string>> $rows
     */
    private function block(string $title, array $rows): void
    {
        if ([] === $rows) {
            return;
        }

        $this->output->line();
        $this->output->line($title);
        $this->output->table(['', ''], $rows, false);
    }
}
