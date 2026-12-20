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

namespace Crest\Project;

use Crest\Console\Exceptions\Exception;
use Crest\Contracts\Project\ProjectContext;

use function array_filter;
use function array_keys;
use function dirname;
use function explode;
use function implode;
use function in_array;
use function is_array;
use function is_file;
use function is_string;
use function ksort;
use function sprintf;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;
use function trim;

/**
 * Everything a generator needs to know about the project it is writing into,
 * including the one mapping nothing else may re-derive: which namespace a
 * configured directory belongs to.
 *
 * crest.php marks a crest project, and it is required (D07). The project root
 * is the folder of the crest.php that the root rule finds (see file()).
 *
 * @internal A package uses ProjectContext, from Project::context().
 */
final class Config implements ProjectContext
{
    /**
     * The error when the root rule finds no crest.php.
     */
    public const MISSING = "no crest.php found; run 'crest init'";

    /**
     * The path keys of folders that hold no classes. They have no namespace,
     * so their folder need not be in a psr-4 folder of composer.json.
     */
    public const NO_CLASS_PATHS = ['views'];

    /**
     * The view engine of an MVC project with no `templateEngine` key (#85).
     */
    public const PHTML = 'phtml';

    /**
     * The default paths that all flavors share: an artifact that is the same
     * class in each flavor, for example a crest command.
     */
    private const SHARED_PATHS = [
        'command' => Layout::SOURCE . '/Command',
    ];

    /**
     * @param array<string, string> $paths
     * @param array<string, string> $namespaces
     * @param array<string, string> $psr4
     * @param list<string>          $declared   Top-level keys the config file
     *                                          actually stated, so a reader can
     *                                          tell those from the defaults.
     */
    private function __construct(
        private readonly Flavor $flavor,
        private readonly string $namespace,
        private readonly string $root,
        private readonly array $paths,
        private readonly array $namespaces,
        private readonly array $psr4,
        private readonly string $source,
        private readonly Runtime $runtime,
        private readonly array $declared = [],
        private readonly ?string $bootstrap = null,
        private readonly mixed $models = [],
        private readonly string $templateEngine = self::PHTML,
    ) {
    }

    /**
     * Where each generated artifact lands when crest.php does not say: the
     * shared set, and the set of the flavor over it (the flavor wins on the
     * same key).
     *
     * Keyed by flavor rather than one flat set, because most artifacts are
     * flavor-specific: a provider registers against `Phalcon\Container` under
     * ADR and against DI under MVC, so one flat set would offer every project
     * directories for artifacts it can never generate. An artifact that is the
     * same class in each flavor is in SHARED_PATHS.
     *
     * ADR and MVC have sets of their own. CLI gets its keys when its
     * generators land - defaults no command reads would show up in
     * `config:show` as locations that mean nothing.
     *
     * The keys are sorted, so crest.php lists them in the same order for each
     * flavor.
     *
     * @return array<string, string>
     */
    public static function defaultPaths(Flavor $flavor): array
    {
        $paths = [
            ...self::SHARED_PATHS,
            ...match ($flavor) {
                Flavor::ADR => [
                    'action'     => Layout::SOURCE . '/Action',
                    'middleware' => Layout::SOURCE . '/Middleware',
                    'provider'   => Layout::SOURCE . '/Provider',
                    // make:repository (#84).
                    'repository' => Layout::SOURCE . '/Repository',
                    'responder'  => Layout::SOURCE . '/Responder',
                ],
                Flavor::CLI => [],
                Flavor::MVC => [
                    'controller' => Layout::SOURCE . '/Controllers',
                    'form'       => Layout::SOURCE . '/Forms',
                    'model'      => Layout::SOURCE . '/Models',
                    // One folder for all the modules (#55).
                    'module'     => Layout::SOURCE . '/Modules',
                    'provider'   => Layout::SOURCE . '/Providers',
                    // The layout of the Phalcon sample applications (vokuro,
                    // invo), with one fixed theme.
                    'views'      => 'themes/default',
                ],
            },
        ];

        ksort($paths);

        return $paths;
    }

    /**
     * The configuration that find() loads. No crest.php stops the command
     * with the crest init hint.
     *
     * @param string|null $directory  Where the walk up starts. Null or empty
     *                                for the working directory.
     * @param string|null $configFile An explicit crest.php, instead of the
     *                                walk up. Null or empty for none.
     */
    public static function discover(?string $directory = null, ?string $configFile = null): self
    {
        return self::find($directory, $configFile) ?? throw new Exception(self::MISSING);
    }

    /**
     * The root rule: the explicit config file, else the nearest crest.php on
     * the walk up from the directory, or from the working directory. Null
     * when there is none. An empty value reads as absent. The walk starts
     * at Locator::start(), so a relative or missing directory cannot lead
     * to another project.
     */
    public static function file(?string $directory = null, ?string $configFile = null): ?string
    {
        if (null !== $configFile && '' !== $configFile) {
            if (false === is_file($configFile)) {
                throw new Exception(sprintf('%s was not found', $configFile));
            }

            return $configFile;
        }

        return Locator::locate(Locator::start($directory));
    }

    /**
     * The configuration of the crest.php that file() finds, or null when
     * there is none. A caller that must know if a project exists, and then
     * read it, walks up one time only.
     *
     * @param string|null $directory  Where the walk up starts. Null or empty
     *                                for the working directory.
     * @param string|null $configFile An explicit crest.php, instead of the
     *                                walk up. Null or empty for none.
     */
    public static function find(?string $directory = null, ?string $configFile = null): ?self
    {
        $file = self::file($directory, $configFile);

        if (null === $file) {
            return null;
        }

        /** @var array<string, mixed> $declared */
        $declared = require $file;

        return self::fromArray($declared, dirname($file), $file);
    }

    /**
     * The project root: the folder of the crest.php that file() finds.
     */
    public static function rootFor(?string $directory = null, ?string $configFile = null): string
    {
        return dirname(self::required($directory, $configFile));
    }

    /**
     * @param array<string, mixed> $declared
     */
    private static function fromArray(array $declared, string $root, string $source): self
    {
        $stated = [];

        // `namespaces` is deliberately absent: nothing reads its origin yet, and
        // tracking a key no caller asks about is a claim with no way to be wrong.
        foreach (['bootstrap', 'flavor', 'namespace', 'paths', 'runtime', 'templateEngine'] as $key) {
            if (true === isset($declared[$key])) {
                $stated[] = $key;
            }
        }

        if (true === is_array($declared['runtime'] ?? null) && true === isset($declared['runtime']['service'])) {
            $stated[] = 'runtime.service';
        }

        $flavor = Flavor::MVC;
        if (true === isset($declared['flavor']) && true === is_string($declared['flavor'])) {
            $flavor = Flavor::tryFrom($declared['flavor'])
                ?? throw new Exception(sprintf("unknown flavor '%s'", $declared['flavor']));
        }

        $namespace = 'App';
        if (true === isset($declared['namespace']) && true === is_string($declared['namespace'])) {
            $namespace = trim($declared['namespace'], '\\');
        }

        $paths = self::defaultPaths($flavor);
        if (true === isset($declared['paths']) && true === is_array($declared['paths'])) {
            /** @var array<string, false|string> $supplied */
            $supplied = $declared['paths'];
            $paths    = [...$paths, ...$supplied];

            // Per key, not just the block: declaring `views` leaves `action` on
            // its default, and calling that one declared would be a lie.
            foreach (array_keys($supplied) as $name) {
                $stated[] = 'paths.' . $name;
            }
        }

        // `'views' => false`: an MVC project with no views (#83). The path is
        // not there, as in an ADR project.
        $paths = array_filter($paths, static fn (false | string $path): bool => false !== $path);

        $namespaces = [];
        if (true === isset($declared['namespaces']) && true === is_array($declared['namespaces'])) {
            /** @var array<string, string> $namespaces */
            $namespaces = $declared['namespaces'];
        }

        $bootstrap = null;
        if (true === isset($declared['bootstrap']) && true === is_string($declared['bootstrap'])) {
            $bootstrap = $declared['bootstrap'];
        }

        // The view engine of an MVC project (#85). No key is phtml.
        $engine = self::PHTML;
        if (true === isset($declared['templateEngine']) && true === is_string($declared['templateEngine'])) {
            $engine = strtolower($declared['templateEngine']);
        }

        return new self(
            $flavor,
            $namespace,
            $root,
            $paths,
            $namespaces,
            // crest.php never restates the autoload map; namespaceFor()
            // still needs it whenever `namespaces` does not answer the
            // question outright.
            Manifest::psr4($root),
            $source,
            Runtime::fromConfig($declared['runtime'] ?? null),
            $stated,
            $bootstrap,
            // make:model checks the models key (#53), so a bad value stops only make:model.
            $declared['models'] ?? [],
            $engine
        );
    }

    /**
     * The crest.php that file() finds. No crest.php stops the command with the
     * crest init hint.
     */
    private static function required(?string $directory, ?string $configFile): string
    {
        return self::file($directory, $configFile) ?? throw new Exception(self::MISSING);
    }

    /**
     * How the project boots, as declared - either a front controller class or
     * a path to a file returning a container. Null when nothing was declared.
     *
     * Returned verbatim rather than resolved, because the two forms resolve
     * differently and only the caller knows which it is looking at.
     *
     * Services and listeners cannot be read off the filesystem the way routes
     * can: they exist only once the application has registered them.
     */
    public function bootstrap(): ?string
    {
        return $this->bootstrap;
    }

    public function flavor(): Flavor
    {
        return $this->flavor;
    }

    /**
     * True when the project has a `views` path. An ADR project has none, and
     * an MVC project has none with `'views' => false` (#83).
     */
    public function hasViews(): bool
    {
        return true === isset($this->paths['views']);
    }

    /**
     * Whether the config file stated this key, as opposed to it taking a
     * default. `bootstrap`, `flavor`, `namespace`, `paths`, `paths.<name>` for
     * one path, `runtime`, or `runtime.service`.
     */
    public function isDeclared(string $key): bool
    {
        return in_array($key, $this->declared, true);
    }

    /**
     * The `models` key of crest.php, as the file has it, or [] (#53).
     * make:model and config:show check it (Crest\Generator\ModelNames):
     * Crest\Project does not import Crest\Generator (#48), and a bad value
     * stops only make:model.
     */
    public function models(): mixed
    {
        return $this->models;
    }

    public function namespace(): string
    {
        return $this->namespace;
    }

    /**
     * The namespace a named location maps to.
     *
     * An explicit `namespaces` entry in crest.php wins. Otherwise the answer
     * comes from composer.json's psr-4 map - the authoritative statement of
     * which prefix covers which directory - by finding the longest declared
     * directory that prefixes this path and appending the remainder.
     *
     * PSR-4 maps directory segments to namespace segments verbatim, so the
     * remainder is used as-is with no case transformation.
     *
     * Throws when no psr-4 entry covers the path: that configuration cannot
     * autoload whatever is written there, and a clear error is worth more than
     * a plausible guess.
     */
    public function namespaceFor(string $key): string
    {
        if (true === isset($this->namespaces[$key])) {
            return trim($this->namespaces[$key], '\\');
        }

        // substr, not str_replace: a global replace would also strip a repeat
        // of the root further down the path.
        $relative = trim(substr($this->path($key), strlen($this->root)), '/');
        $best     = null;
        $prefix   = '';

        foreach ($this->psr4 as $candidate => $directory) {
            $directory = trim($directory, '/');

            if (
                $relative !== $directory
                && false === str_starts_with($relative, $directory . '/')
            ) {
                continue;
            }

            if (null !== $best && strlen($directory) <= strlen($best)) {
                continue;
            }

            $best   = $directory;
            $prefix = trim($candidate, '\\');
        }

        if (null === $best) {
            throw new Exception(
                sprintf("no psr-4 autoload entry covers '%s'", $relative)
            );
        }

        $remainder = trim(substr($relative, strlen($best)), '/');

        if ('' === $remainder) {
            return $prefix;
        }

        return $prefix . '\\' . implode('\\', explode('/', $remainder));
    }

    /**
     * Absolute path for a named location.
     */
    public function path(string $key): string
    {
        if (false === isset($this->paths[$key])) {
            throw new Exception(sprintf("unknown path '%s'", $key));
        }

        return $this->root . '/' . trim($this->paths[$key], '/');
    }

    /**
     * Every named location, resolved to an absolute path.
     *
     * @return array<string, string>
     */
    public function paths(): array
    {
        $resolved = [];

        foreach (array_keys($this->paths) as $key) {
            $resolved[$key] = $this->path($key);
        }

        return $resolved;
    }

    public function root(): string
    {
        return $this->root;
    }

    /**
     * Where the project commands run (the `runtime` key).
     */
    public function runtime(): Runtime
    {
        return $this->runtime;
    }

    /**
     * The crest.php this was read from.
     */
    public function source(): string
    {
        return $this->source;
    }

    /**
     * The view engine of an MVC project, in lowercase: the `templateEngine`
     * key, else phtml (#85). make:scaffold writes its views for it.
     */
    public function templateEngine(): string
    {
        return $this->templateEngine;
    }
}
