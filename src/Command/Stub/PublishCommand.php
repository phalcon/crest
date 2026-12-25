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

namespace Crest\Command\Stub;

use Crest\Catalog\Catalog;
use Crest\Catalog\StubPaths;
use Crest\Command\Exceptions\FlavorOnlyForProjectStubs;
use Crest\Command\Exceptions\NotAStubName;
use Crest\Command\Exceptions\StubNotPackaged;
use Crest\Command\ProjectCommand;
use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Console\Rules\Choices;
use Crest\Console\Rules\Rules;
use Crest\Creation\ProjectName;
use Crest\Creation\Skeletons;
use Crest\Flavor\Flavor;
use Crest\Flavor\Flavors;
use Crest\Paths;
use Crest\Project\ConfigFile;
use Crest\Project\ConfigReader;
use Crest\Project\ProjectLocator;
use Crest\Stub\ArtifactWriter;
use Crest\Stub\Stub;

use function basename;
use function file_get_contents;
use function is_file;
use function preg_match;
use function sprintf;
use function str_starts_with;
use function strcmp;
use function uksort;

/**
 * Copies packaged stubs into the project so they can be edited.
 *
 * The stub lookup has always worked - a file under the project's override
 * directory wins over the packaged one - but nothing told anybody it was
 * there, and guessing the layout is not a reasonable ask. This command is
 * what makes the mechanism discoverable.
 *
 * Renders nothing, so it is the one generator-adjacent command with no stub of
 * its own. The list of the flavor gives the stubs to copy. Each copy goes to
 * the path that the lookup reads for the file of the list, for example
 * resources/stubs/shared/model.stub.
 *
 * When the flavor folder of the project has a copy with a name of the file,
 * and that copy is not the copy of the file of the list, the copy in the
 * flavor folder wins for that name. The command prints a note that names it:
 * an edit of the new copy has no effect for that name then. A file that two
 * names share is copied one time, with a note for each name.
 *
 * A project stub goes into the folder of --directory or the working directory,
 * where `new` reads it. --flavor gives its flavor, as for `new`. Without
 * --flavor, the flavor is the one of the crest.php in that folder, because
 * make:database reads project stubs from the project root with that flavor;
 * a folder with no crest.php gives mvc, also a project before init. For the other stubs, the
 * flavor comes from crest.php, and --flavor is an error.
 */
final class PublishCommand extends ProjectCommand
{
    /**
     * A packaged stub name. Hyphens are in because `action-view` is one.
     */
    private const NAME = '/^[A-Za-z0-9_-]+\z/';

    /**
     * The folder of the stubs that more than one flavor uses. A publish with
     * no name copies them last.
     */
    private const SHARED = 'shared/';

    private string $packagedRoot;

    /**
     * A test gives a packaged stubs folder of its own. Crest uses the stubs of
     * its package.
     */
    public function __construct(?string $packagedRoot = null)
    {
        $this->packagedRoot = $packagedRoot ?? Paths::stubs();
    }

    public function define(): Definition
    {
        return Definition::for('stub:publish', 'Copy packaged stubs into the project for editing')
            ->argument('name', false, 'A single stub, e.g. action. Omit to publish them all')
            ->option(
                'flavor=s',
                'The flavor of a project stub. Default: the flavor of crest.php in the folder, else mvc'
            )
            ->option('force', 'Overwrite stubs the project has already published')
            ->help(
                'Copies the packaged stubs into resources/stubs of the project, where crest looks for them first. '
                . 'Edit the copies to change what the generators write. A project stub, which new, init and '
                . 'make:database use, is copied only when you give its name.'
            )
            ->example('stub:publish', 'all the stubs')
            ->example('stub:publish action');
    }

    public function handle(Input $input, Output $output): int
    {
        $name  = $input->argumentString('name');
        $force = true === $input->option('force');
        $given = $input->optionStringOrNull('flavor');

        // A project stub goes into the folder where `new` reads it. --flavor
        // gives its flavor, as for `new`. Without it, the flavor of the
        // crest.php in that folder: in a project, make:database reads project
        // stubs with that flavor (#187).
        if (true === str_starts_with($name, Stub::PROJECT_PREFIX)) {
            $root   = ProjectName::parent($input);
            $flavor = Skeletons::for($given ?? $this->folderFlavor($root))->flavor()->value;
        } elseif (null !== $given) {
            throw new FlavorOnlyForProjectStubs();
        } else {
            $config = $this->config($input);
            $root   = $config->root();
            $flavor = $config->flavor()->value;
        }

        foreach ($this->sources($flavor, $name) as $entry => $names) {
            $target = StubPaths::overridePath($root, $entry);

            if (true === is_file($target) && false === $force) {
                $output->line(
                    sprintf('Skipped %s; it exists already, pass --force to overwrite', $target)
                );
            } else {
                ArtifactWriter::write(
                    $target,
                    (string) file_get_contents(StubPaths::packagedPath($this->packagedRoot, $entry))
                );

                $output->success(sprintf('Published %s', $target));
            }

            // A copy in the flavor folder of the project wins over the copy of
            // the file of the list, so an edit of that copy has no effect for
            // the name of the winner.
            foreach ($names as $stub) {
                $winner = StubPaths::overridePath($root, $flavor . '/' . $stub);

                if ($winner !== $target && true === is_file($winner)) {
                    $output->line(sprintf('Note: crest uses %s, because the flavor folder comes first', $winner));
                }
            }
        }

        return 0;
    }

    public function rules(): Rules
    {
        return new Rules(Choices::option('flavor', Skeletons::flavors()));
    }

    protected function flavors(): array
    {
        return Flavor::cases();
    }

    /**
     * The flavor of the crest.php in the folder, or mvc when the folder has
     * none. Only the folder counts: a crest.php above it is another project.
     */
    private function folderFlavor(string $root): string
    {
        $file = $root . '/' . ProjectLocator::FILENAME;

        if (false === is_file($file)) {
            return Flavors::DEFAULT->value;
        }

        /** @var array<string, mixed> $declared */
        $declared = ConfigFile::load($file);

        return ConfigReader::flavor($declared)->value;
    }

    /**
     * The end of the error for a stub that the flavor does not have. A project
     * stub gets its flavor from --flavor or from the crest.php of its folder,
     * and --flavor can change it, so the error names the flavor that has the
     * stub. The given flavor does not have it, so the first flavor
     * that has it is another one. An artifact stub gets its flavor from
     * crest.php, and gets no hint.
     */
    private function hint(Catalog $catalog, string $name): string
    {
        if (false === str_starts_with($name, Stub::PROJECT_PREFIX)) {
            return '';
        }

        foreach (Skeletons::flavors() as $other) {
            if (null !== $catalog->list($other)->entry($name)) {
                return sprintf('; the %s flavor has it: pass --flavor=%s', $other, $other);
            }
        }

        return '';
    }

    /**
     * The entries of the list of the flavor that this run copies, each with
     * its names in the list. The stubs of the shared folder come last,
     * whatever the names of the other folders. In each part, the stubs are in
     * the byte order of their files, so the output is the same on each
     * machine: action-view.stub comes before action.stub.
     *
     * Reads the package rather than going through Stub::resolve():
     * resolution prefers a project override, and publishing an already-published
     * stub over itself is not a copy anyone asked for.
     *
     * @return array<string, list<string>> entry => names
     */
    private function sources(string $flavor, string $name): array
    {
        // A name is a name, not a path. Without this, `stub:publish
        // ../../elsewhere/thing` resolves and copies a file from outside the
        // package - harmless on a developer's own machine, but the failure
        // it produces otherwise explains nothing. The check comes before the
        // lists are read, so a broken list does not hide it.
        if ('' !== $name && 0 === preg_match(self::NAME, $name)) {
            throw new NotAStubName($name);
        }

        $root    = $this->packagedRoot;
        $catalog = new Catalog($root);
        $list    = $catalog->list($flavor);

        if ('' !== $name) {
            $entry = $list->entry($name) ?? throw new StubNotPackaged($flavor, $name, $this->hint($catalog, $name));

            return [$entry => $list->namesOf($entry)];
        }

        $found = [];

        // The project stubs are for new, init and make:database, not for the
        // generators. The fragment stubs hold pieces of the framework API and
        // guidance text, and a copy does not get the changes of later
        // releases. Thus a publish with no name leaves both
        // out. A publish by name still copies them.
        foreach ($list->entries() as $entry) {
            $stub = basename($entry);

            if (
                true === str_starts_with($stub, Stub::PROJECT_PREFIX)
                || true === str_starts_with($stub, Stub::FRAGMENT_PREFIX)
            ) {
                continue;
            }

            $found[$entry] = $list->namesOf($entry);
        }

        $key = static fn (string $entry): string => (true === str_starts_with($entry, self::SHARED) ? '1' : '0')
            . StubPaths::packagedPath($root, $entry);

        uksort($found, static fn (string $a, string $b): int => strcmp($key($a), $key($b)));

        return $found;
    }
}
