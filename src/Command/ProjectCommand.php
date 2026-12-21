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
use Crest\Console\Command\Command;
use Crest\Console\Exceptions\Exception;
use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Creation\Skeletons;
use Crest\Flavor\Flavor;
use Crest\Generator\Model\ModelFragments;
use Crest\Generator\Model\ModelPlan;
use Crest\Generator\Model\ModelReport;
use Crest\Generator\Model\ModelWriter;
use Crest\Paths;
use Crest\Project\ClassName;
use Crest\Project\Config;
use Crest\Stub\ArtifactWriter;
use Crest\Stub\Outcome;
use Crest\Stub\Placement;
use Crest\Stub\Stub;

use function array_filter;
use function array_map;
use function array_values;
use function implode;
use function in_array;
use function sprintf;

/**
 * Base for the commands of crest that read the project they run against.
 *
 * `--directory` and `--config` are global options the kernel merges into each
 * definition; Project::config() resolves them. It lives here rather than on
 * Crest\Console\Command\Command because that class may not reference
 * Crest\Project - Crest\Console stays independent of the rest of the tool,
 * which IsolationTest enforces.
 *
 * Each subclass declares the flavors that it runs in (flavors()). supports()
 * is the one rule for them: config() stops a command for a different flavor
 * with it, and `crest list` and `crest guide` hide the command with it
 * (shownIn()).
 *
 * Not for packages: a package that adds commands extends
 * Crest\Console\Command\Command and calls Project::context().
 *
 * @internal
 */
abstract class ProjectCommand extends Command
{
    private const KEPT = 'pass --force to replace it';

    /**
     * The rule of the commands that a project of the flavor shows: each
     * command that is not a ProjectCommand, and each ProjectCommand that
     * supports the flavor.
     *
     * @return Closure(Command): bool
     */
    public static function shownIn(Flavor $flavor): Closure
    {
        return static fn (Command $command): bool => false === $command instanceof self
            || true === $command->supports($flavor);
    }

    /**
     * The flavors of shownFlavors() for the end of the help. No line when
     * there is no flavor to show.
     *
     * @return list<string>
     */
    public function notes(): array
    {
        $flavors = $this->shownFlavors();

        if ([] === $flavors) {
            return [];
        }

        return [
            'Flavors: ' . implode(', ', array_map(static fn (Flavor $flavor): string => $flavor->value, $flavors)),
        ];
    }

    /**
     * The flavors of this command that `new` can create, in the order of
     * Flavor::cases(). The help and the reference of the commands use this
     * rule. A flavor without a skeleton (CLI) does not show.
     *
     * @return list<Flavor>
     */
    final public function shownFlavors(): array
    {
        return array_values(
            array_filter(
                Flavor::cases(),
                fn (Flavor $flavor): bool => true === $this->supports($flavor)
                    && true === in_array($flavor->value, Skeletons::flavors(), true)
            )
        );
    }

    /**
     * Whether this command runs in a project of the flavor. The check in
     * config() and the listing both use this rule, and nothing else reads
     * flavors().
     */
    final public function supports(Flavor $flavor): bool
    {
        return in_array($flavor, $this->flavors(), true);
    }

    /**
     * The configuration of the project. A command that does not support the
     * flavor of the project stops here, before it does any work.
     */
    protected function config(Input $input): Config
    {
        $config = Project::config($input);
        $flavor = $config->flavor();

        if (false === $this->supports($flavor)) {
            throw new Exception(
                sprintf(
                    "%s does not support the '%s' flavor of this project; it supports: %s",
                    $input->command,
                    $flavor->value,
                    implode(
                        ', ',
                        array_map(static fn (Flavor $supported): string => $supported->value, $this->flavors())
                    )
                )
            );
        }

        return $config;
    }

    /**
     * The flavors that this command runs in. Flavor::cases() for all of them.
     *
     * @return list<Flavor>
     */
    abstract protected function flavors(): array;

    /**
     * Where a user-named artifact goes.
     *
     * Takes the name rather than the Input it came from: reading the `name`
     * argument here would be an unwritten contract with every subclass, and a
     * generator that called its argument something else would get a confusing
     * complaint about the empty string.
     *
     * The name is validated before any configuration is read, so a typo is
     * reported as a typo rather than as whatever the psr-4 map happens to say
     * about the directory it would have landed in.
     */
    protected function placement(Config $config, string $name, string $key, string $suffix): Placement
    {
        $class = ClassName::suffixed($name, $suffix);

        return Placement::in($config->path($key), $config->namespaceFor($key), $class);
    }

    /**
     * One line for a base that crest owns (renderOwned()): none when it did
     * not change, and a note when crest kept it. make:controller and
     * make:model use it, so the three lines have one copy.
     */
    protected function reportOwned(Output $output, Outcome $outcome, string $file): void
    {
        if (Outcome::Kept === $outcome) {
            $output->line(
                sprintf(
                    'Kept %s: it has no "%s" line, so crest does not change it',
                    $file,
                    ArtifactWriter::MARKER
                )
            );

            return;
        }

        if (Outcome::Unchanged !== $outcome) {
            $output->success(sprintf('%s %s', Outcome::Created === $outcome ? 'Created' : 'Updated', $file));
        }
    }

    /**
     * The stubs of the project: its overrides first, then the packaged
     * copies.
     */
    protected function stub(Config $config): Stub
    {
        return new Stub(Paths::stubs(), $config->flavor()->value, $config->root());
    }

    /**
     * The writer a generator renders through.
     *
     * Assembly was repeated verbatim in every make:* command, which meant five
     * copies of the stub resolution order - packaged root, then project root -
     * and five places to change when it moves.
     *
     * stub:publish deliberately does not come through here: it copies rather
     * than renders, so it has no stub to construct a writer around and uses the
     * static ArtifactWriter::write() instead.
     */
    protected function writer(Config $config): ArtifactWriter
    {
        return new ArtifactWriter($this->stub($config));
    }

    /**
     * The write phase of one table: the base, its lines, and the model. The
     * lines are the lines of make:model <table>. make:model and make:scaffold
     * use it.
     *
     * @param string $kept The end of the line for a model that exists
     */
    protected function writeTable(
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
}
