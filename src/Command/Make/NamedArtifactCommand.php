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
use Crest\Project\Config;
use Crest\Stub\Placement;
use Crest\Stub\Stub;

use function sprintf;
use function ucfirst;

/**
 * Base for a make:* command that writes one class from a user-given name.
 *
 * A subclass gives key(), suffix(), description(), example(), help() and
 * flavors(). The first example of the help comes from example().
 * This class declares the `name` argument and the `--force` option, because it
 * reads both. A subclass whose stub needs more values overrides replacements().
 *
 * What the developer must do to make the class run is in the stub
 * `fragment-guidance-<key>`: guidance() prints it after "Created" when the
 * list of the flavor names it, or when the project has it in the folder of
 * its flavor.
 *
 * @internal
 */
abstract class NamedArtifactCommand extends ProjectCommand
{
    public function define(): Definition
    {
        $key = $this->key();

        return Definition::for('make:' . $key, $this->description())
            ->argument('name', true, sprintf('%s name, e.g. %s', ucfirst($key), $this->example()))
            // No declared default: resolveOptions() supplies false for a flag
            // without consulting one, so passing it would state something that
            // is never read.
            ->option('force', sprintf('Overwrite an existing %s', $key))
            ->help($this->help())
            ->example('make:' . $key . ' ' . $this->example());
    }

    public function handle(Input $input, Output $output): int
    {
        $key       = $this->key();
        $config    = $this->config($input);
        $placement = $this->placement($config, $input->argumentString('name'), $key, $this->suffix());
        $values    = [
            'namespace' => $placement->namespace,
            'class'     => $placement->class,
        ] + $this->replacements($placement);

        $this->writer($config)->render($placement->file, $key, $values, true === $input->option('force'));

        $output->success(sprintf('Created %s', $placement->file));

        $this->guidance($config, $output, $values);

        return 0;
    }

    /**
     * The command description, for example `Create an ADR middleware`.
     */
    abstract protected function description(): string;

    /**
     * An example name for the help text, for example `Auth`.
     */
    abstract protected function example(): string;

    /**
     * Prints the stub `fragment-guidance-<key>` with the values of the class.
     * A generator with nothing to say has no fragment. A project can add one
     * in the folder of its flavor, or change the packaged one.
     *
     * A variant gives the stub `fragment-guidance-<key>-<variant>`: for
     * example, make:controller --module prints `-module` (#55).
     *
     * @param array<string, string> $values
     */
    protected function guidance(Config $config, Output $output, array $values, string $variant = ''): void
    {
        $stub     = $this->stub($config);
        $guidance = Stub::FRAGMENT_PREFIX . 'guidance-' . $this->key() . ('' === $variant ? '' : '-' . $variant);

        if (true === $stub->has($guidance)) {
            $output->write($stub->render($guidance, $values));
        }
    }

    /**
     * The help text of the command: plain text, in short sentences.
     */
    abstract protected function help(): string;

    /**
     * The configuration key. It selects the configured path, the namespace and
     * the stub.
     */
    abstract protected function key(): string;

    /**
     * Stub values in addition to `namespace` and `class`.
     *
     * @return array<string, string>
     */
    protected function replacements(Placement $placement): array
    {
        return [];
    }

    /**
     * The suffix of the class name, for example `Middleware`.
     */
    abstract protected function suffix(): string;
}
