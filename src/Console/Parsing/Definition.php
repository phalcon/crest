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

namespace Crest\Console\Parsing;

use Crest\Console\Parsing\Exceptions\Exception;

use function sprintf;

/**
 * A command's schema. Declared once, then used for four things: binding argv
 * and reading a few options out of argv for another reader (both in
 * Binder), rendering usage, and rejecting nonsense before a command runs.
 *
 * A command declares its schema with for(), argument() and option().
 *
 * @api
 */
final class Definition
{
    /** @var list<Argument> */
    private array $arguments = [];

    /** @var list<Example> */
    private array $examples = [];

    private string $help = '';

    /** @var list<Option> */
    private array $options = [];

    private function __construct(
        private readonly string $name,
        private readonly string $description,
    ) {
    }

    public static function for(string $name, string $description = ''): self
    {
        return new self($name, $description);
    }

    public function argument(
        string $name,
        bool $required = false,
        string $description = '',
        mixed $default = null,
    ): static {
        if (true === $required) {
            foreach ($this->arguments as $existing) {
                if (false === $existing->required) {
                    throw new Exception(
                        sprintf(
                            "required argument '%s' cannot follow optional argument '%s'",
                            $name,
                            $existing->name
                        )
                    );
                }
            }
        }

        $this->arguments[] = new Argument($name, $required, $default, $description);

        return $this;
    }

    /**
     * Adds an example to the help. Write the line without the tool name.
     */
    public function example(string $line, string $comment = ''): static
    {
        $this->examples[] = new Example($line, $comment);

        return $this;
    }

    /**
     * The declared option with this long or short name. Null when there is
     * none.
     *
     * @internal For the console core and the tool that runs it. A command only
     *           declares its schema.
     */
    public function findOption(string $name): ?Option
    {
        foreach ($this->options as $option) {
            if ($option->name === $name || $option->short === $name) {
                return $option;
            }
        }

        return null;
    }

    /**
     * @return list<Argument>
     */
    public function getArguments(): array
    {
        return $this->arguments;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * @return list<Example>
     */
    public function getExamples(): array
    {
        return $this->examples;
    }

    public function getHelp(): string
    {
        return $this->help;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return list<Option>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * Sets the help text. It shows after the usage line. Separate the
     * paragraphs with an empty line.
     */
    public function help(string $text): static
    {
        $this->help = $text;

        return $this;
    }

    /**
     * Folds another definition's options into this one, keeping this
     * definition's name. Used by the kernel to merge global options into each
     * command. Collisions are a programming error, not user input.
     *
     * @internal For the console core and the tool that runs it. A command only
     *           declares its schema.
     */
    public function merge(self $other): static
    {
        foreach ($other->getOptions() as $option) {
            $this->guardAgainstCollision($option);

            $this->options[] = $option;
        }

        return $this;
    }

    /**
     * @param string $spec `name`, `name|s`, `name=s`, `name=s?` or `name=l`
     */
    public function option(string $spec, string $description = '', mixed $default = null): static
    {
        $option = OptionSpec::parse($spec, $description, $default);

        $this->guardAgainstCollision($option);

        $this->options[] = $option;

        return $this;
    }

    private function guardAgainstCollision(Option $option): void
    {
        if (null !== $this->findOption($option->name)) {
            throw new Exception(sprintf("option '--%s' is already declared", $option->name));
        }

        if (null !== $option->short && null !== $this->findOption($option->short)) {
            throw new Exception(sprintf("option '-%s' is already declared", $option->short));
        }
    }
}
