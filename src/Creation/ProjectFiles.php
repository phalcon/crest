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

namespace Crest\Creation;

use Crest\Creation\Exceptions\TargetNotADirectory;
use Crest\Creation\Exceptions\TargetNotEmpty;
use Crest\Project\Config;
use Crest\Project\Layout;
use Crest\Stub\ArtifactWriter;
use Crest\Stub\Delimiters;
use Crest\Stub\PlaceholderCheck;
use Crest\Stub\Stub;
use FilesystemIterator;

use function array_diff_key;
use function array_filter;
use function chmod;
use function file_exists;
use function is_dir;
use function str_replace;

use const ARRAY_FILTER_USE_KEY;

/**
 * The files of a new project: the project stubs, the files of its skeleton,
 * its first artifacts and the files of its database.
 */
final class ProjectFiles
{
    /**
     * Stub name => path in the new project: the files of every flavor. Each
     * flavor has its own project-front, and its own parts of project-readme
     * (#187): the list of the flavor gives their files. The other files of a
     * flavor come from its skeleton: the skeleton of a web flavor adds WEB.
     */
    public const FILES = [
        Stub::PROJECT_PREFIX . 'composer'   => 'composer.json',
        Stub::PROJECT_PREFIX . 'config'     => 'crest.php',
        Stub::PROJECT_PREFIX . 'env'        => Layout::ENV_FILE,
        Stub::PROJECT_PREFIX . 'gitignore'  => '.gitignore',
        Stub::PROJECT_PREFIX . 'readme'     => 'README.md',
        Stub::PROJECT_PREFIX . 'launcher'   => self::LAUNCHER,
        Stub::PROJECT_PREFIX . 'compose'    => 'docker-compose.yml',
        Stub::PROJECT_PREFIX . 'dockerfile' => 'resources/docker/Dockerfile',
        Stub::PROJECT_PREFIX . 'front'      => Layout::SOURCE . '/' . Layout::FRONT . '.php',
    ];

    /**
     * Variant => the composer requirement and its constraint. cphalcon 5.24.1
     * and phalcon/phalcon 6.0.0 are the first releases with all the fixes
     * that crest needs (#100). The PIE build of cphalcon 5.24.0 does not have
     * three of them. phalcon/phalcon brings phalcon/phql and phalcon/volt.
     */
    public const PHALCON = [
        'v5' => ['ext-phalcon', '^5.24.1'],
        'v6' => ['phalcon/phalcon', '^6.0'],
    ];

    /**
     * Stub name => path in the new project: the files of a web flavor (a
     * ServesHttp flavor). The router of PHP's built-in server sends each
     * request to the index file of the document root.
     */
    public const WEB = [
        Stub::PROJECT_PREFIX . 'htrouter' => Layout::ROUTER,
        Stub::PROJECT_PREFIX . 'index'    => Layout::DOCUMENT_ROOT . '/index.php',
    ];

    /**
     * The crest that the new project requires. This crest creates the project,
     * and the project crest (vendor/bin/crest) runs the project commands,
     * because they need the project autoloader and its Phalcon.
     */
    private const CREST = '^2.0';

    /**
     * The launcher in the project root. `./crest` runs crest with docker
     * only: PHP on the host is not necessary.
     */
    private const LAUNCHER = 'crest';

    /**
     * Placeholder => the part and the main stub, each with no prefix: the
     * lines of the shared project stubs that are not the same for each
     * flavor (#187). The list of each flavor names the file of each part, so
     * no code picks the text.
     */
    private const PARTS = [
        'composePorts'      => ['compose-ports', 'compose'],
        'dockerfileCommand' => ['dockerfile-command', 'dockerfile'],
        'envPort'           => ['env-port', 'env'],
    ];

    /**
     * The placeholders of #54, and the project stub of each. A copy of a stub
     * that a team published before #54 does not have them (spec 3.5). From
     * #83, implicitView: a project with no views needs it. The other values
     * of the views are lines that a copy from before #83 has as text. From
     * #85, templateEngine: a Volt project needs it.
     */
    private const PLACEHOLDERS = [
        'databaseEnv'       => 'env',
        'databaseIgnore'    => 'gitignore',
        'databaseInstall'   => 'dockerfile',
        'databaseService'   => 'compose',
        'dbProvider'        => 'front',
        'dbUse'             => 'front',
        'dependsOn'         => 'compose',
        'implicitView'      => 'front',
        'models'            => 'config',
        'registerProviders' => 'front',
        'templateEngine'    => 'config',
    ];

    /**
     * Placeholder => the part of project-readme, with no prefix, and the
     * values that the part adds (#187). The list of each flavor names the
     * file of each part. The README gives its example commands two times, for
     * a global crest and for the launcher: the commands part has {{ crest }}
     * where the command goes. 2.0 had no shared README, so no old copy needs
     * these placeholders: a copy without them is a README of its own.
     */
    private const README_PARTS = [
        'readmeCommands'         => ['readme-commands', ['crest' => 'crest']],
        'readmeIntro'            => ['readme-intro', []],
        'readmeLauncherCommands' => ['readme-commands', ['crest' => './' . self::LAUNCHER]],
        'readmeRows'             => ['readme-rows', []],
        'readmeRun'              => ['readme-run', []],
    ];

    public function __construct(
        private readonly Answers $answers,
        private readonly Stub $stub,
        private readonly string $target
    ) {
    }

    /**
     * Refuses a target that would mix the new project into other files,
     * unless --force says that this is the intent. A missing or empty
     * directory is always correct.
     */
    public static function guard(string $target, bool $force): void
    {
        if (true === file_exists($target) && false === is_dir($target)) {
            throw new TargetNotADirectory($target);
        }

        if (true === $force || false === is_dir($target)) {
            return;
        }

        // FilesystemIterator skips . and .., so valid() is true only when the
        // directory contains something.
        if (true === (new FilesystemIterator($target))->valid()) {
            throw new TargetNotEmpty($target);
        }
    }

    /**
     * The values of a web flavor: the skeleton of a web flavor adds them, as
     * it adds the files of WEB. The other flavors use the shared main stubs
     * with their own parts (#187), so their stubs have no web placeholder.
     *
     * @return array<string, string>
     */
    public static function webValues(): array
    {
        return [
            'documentRoot' => Layout::DOCUMENT_ROOT,
            'port'         => (string) Layout::PORT,
            'portVariable' => Layout::PORT_VARIABLE,
            'router'       => Layout::ROUTER,
        ];
    }

    /**
     * The settings of crest.php.
     */
    public function settings(?bool $camelCase, ?bool $getSet): Settings
    {
        // crest.php holds the decisions of the user. `crest init` writes it
        // through the same stub and the same Settings. A project with no
        // views gets `'views' => false` (#83).
        $paths = Config::defaultPaths($this->answers->flavor);

        if (TemplateEngines::NONE === $this->answers->engine) {
            $paths['views'] = false;
        }

        return new Settings(
            $this->answers->flavor,
            $this->answers->namespace,
            $this->answers->namespace . '\\' . Layout::FRONT,
            $paths,
            $this->answers->runtime,
            $camelCase,
            $getSet,
            // No key is phtml (#85).
            TemplateEngines::VOLT === $this->answers->engine ? $this->answers->engine : null
        );
    }

    /**
     * Renders each file of the project, and then writes them. All files
     * render before the first write. The values of the database and of the
     * skeleton join the values of Settings.
     */
    public function write(Settings $settings, ?bool $camelCase, ?bool $getSet): void
    {
        $skeleton = Skeletons::for($this->answers->flavor->value);

        [$package, $constraint] = self::PHALCON[$this->answers->phalcon];

        $replacements = [
            ...$settings->replacements(),
            'autoloader'        => Layout::AUTOLOADER,
            'crestConstraint'   => self::CREST,
            // The v5 lines of the Dockerfile name the extension also in a v6
            // project, where they are comments.
            'extensionConstraint' => self::PHALCON['v5'][1],
            'front'               => Layout::FRONT,
            'jsonNamespace'       => str_replace('\\', '\\\\', $this->answers->namespace),
            'phalconConstraint'   => $constraint,
            'phalconPackage'      => $package,
            'phalconVariant'      => $this->answers->phalcon,
            'phpVersion'          => $this->answers->php,
            'project'             => $this->answers->name,
            'service'             => $settings->runtime->service,
            'source'              => Layout::SOURCE,
            // The prefix of each line of the extension install in the
            // Dockerfile: active for v5, commented out for v6.
            'v5'                => 'v5' === $this->answers->phalcon ? '' : '# ',
            ...(new DatabaseFiles($this->answers->database))->values($this->stub, $this->answers->name),
            ...$skeleton->values($this->answers),
        ];

        // A web part needs the web values, so the parts render after the
        // values of the skeleton.
        foreach (self::PARTS as $placeholder => [$part]) {
            $replacements[$placeholder] = $this->stub->render(Stub::PROJECT_PREFIX . $part, $replacements);
        }

        foreach (self::README_PARTS as $placeholder => [$part, $values]) {
            $replacements[$placeholder] = $this->stub->render(
                Stub::PROJECT_PREFIX . $part,
                [...$replacements, ...$values]
            );
        }

        // A published copy from before #54 stops here, before the first
        // write, when the project needs one of its new placeholders.
        $this->checkPlaceholders($replacements, $camelCase, $getSet);

        // All files render before the first write. A published stub that does
        // not render then stops the command before it writes a file.
        $files = [];

        foreach ([...self::FILES, ...$skeleton->files($this->answers)] as $stubName => $path) {
            // crest.php gets only the values of Settings, as for `crest init`.
            // Thus an old published copy stops here, and does not drop a key.
            $files[$path] = $this->stub->render(
                $stubName,
                Stub::PROJECT_PREFIX . 'config' === $stubName ? $settings->replacements() : $replacements,
                // A Volt view has [[ name ]] (#85).
                ...Delimiters::of($path)
            );
        }

        // The first artifacts of the flavor, from the stubs of its
        // generators, and the files of the database that no stub renders.
        // A file of the database that exists stays: git ignores the SQLite
        // file, so nothing can restore its data.
        $files = [
            ...$files,
            ...$skeleton->seed($this->stub, $this->answers),
            ...array_filter(
                (new DatabaseFiles($this->answers->database))->files(),
                fn (string $path): bool => false === file_exists($this->target . '/' . $path),
                ARRAY_FILTER_USE_KEY
            ),
        ];

        // guard() has refused a directory that is not empty, unless --force
        // is given. Thus a file that exists here can be overwritten.
        foreach ($files as $path => $contents) {
            ArtifactWriter::write($this->target . '/' . $path, $contents);
        }

        // The return value is not checked: this command has just written the
        // file, so chmod() cannot fail on a usual filesystem.
        chmod($this->target . '/' . self::LAUNCHER, 0o755);
    }

    /**
     * Each placeholder of PLACEHOLDERS that has a value must be in the stub
     * that crest uses: render() drops a value that has no placeholder, and
     * the project would lose its database service, or its models key, with
     * no message. An empty value is not lost, so an old copy works for a
     * project without a database. The models key with camelCase and getSet
     * false says what make:model does with no key, so only true needs the
     * placeholder (#70). A project with no web values needs the placeholder
     * of each part of PARTS in its main stub (#187). The parts of the README
     * are not checked: see README_PARTS.
     *
     * @param array<string, string> $replacements
     */
    private function checkPlaceholders(array $replacements, ?bool $camelCase, ?bool $getSet): void
    {
        $check = new PlaceholderCheck($this->stub, true);

        foreach (self::PLACEHOLDERS as $placeholder => $file) {
            $needed = 'models' === $placeholder
                ? true === $camelCase || true === $getSet
                : '' !== ($replacements[$placeholder] ?? '');

            if (true === $needed) {
                $check->check(Stub::PROJECT_PREFIX . $file, $placeholder);
            }
        }

        // A copy from 2.0 of a main stub has the web lines where the part is
        // now. A project with the web values renders them as in 2.0. A
        // project without them (CLI) needs the placeholder of the part.
        if ([] !== array_diff_key(self::webValues(), $replacements)) {
            foreach (self::PARTS as $placeholder => [, $main]) {
                $check->check(Stub::PROJECT_PREFIX . $main, $placeholder);
            }
        }
    }
}
