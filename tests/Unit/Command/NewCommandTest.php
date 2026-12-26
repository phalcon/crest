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

namespace Crest\Tests\Unit\Command;

use Closure;
use Crest\Catalog\StubPaths;
use Crest\Command\NewCommand;
use Crest\Command\Stub\PublishCommand;
use Crest\Contracts\Process\Runner;
use Crest\Creation\Exceptions\PhalconNotChecked;
use Crest\Creation\ProjectFiles;
use Crest\Paths;
use Crest\Stub\Stub;
use Crest\Tests\Support\GeneratesInAScratchProject;
use Crest\Tests\Support\Process\FakeRunner;
use Crest\Tests\Support\RunsACommandDirectly;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function copy;
use function count;
use function dirname;
use function explode;
use function file_get_contents;
use function file_put_contents;
use function fileperms;
use function json_decode;
use function mkdir;
use function preg_match;
use function sort;
use function sprintf;
use function str_contains;
use function str_replace;
use function strlen;
use function substr;
use function var_export;

use const DIRECTORY_SEPARATOR;
use const JSON_THROW_ON_ERROR;
use const PHP_BINARY;
use const PHP_EOL;
use const PHP_OS_FAMILY;

final class NewCommandTest extends TestCase
{
    use GeneratesInAScratchProject;
    use RunsACommandDirectly;

    protected function setUp(): void
    {
        $this->startScratchProject('new');
    }

    protected function tearDown(): void
    {
        $this->endScratchProject();
    }

    /**
     * The dispatcher of each flavor (#187), byte for byte: the text of each
     * flavor before the shared stub.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function dispatchers(): iterable
    {
        yield 'mvc' => [
            'mvc',
            <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace App\Providers;

                use Phalcon\Di\DiInterface;
                use Phalcon\Di\ServiceProviderInterface;
                use Phalcon\Mvc\Dispatcher;

                /**
                 * The dispatcher. It finds the controllers in App\Controllers.
                 */
                final class DispatcherProvider implements ServiceProviderInterface
                {
                    public function register(DiInterface $di): void
                    {
                        // Not a static closure: the container binds each closure to itself,
                        // and a static closure gives a warning there.
                        $di->setShared('dispatcher', function (): Dispatcher {
                            $dispatcher = new Dispatcher();
                            $dispatcher->setDefaultNamespace('App\Controllers');

                            return $dispatcher;
                        });
                    }
                }

                PHP,
        ];
        yield 'cli' => [
            'cli',
            <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace App\Providers;

                use Phalcon\Cli\Dispatcher;
                use Phalcon\Di\DiInterface;
                use Phalcon\Di\ServiceProviderInterface;

                /**
                 * The dispatcher. It finds the tasks in App\Tasks.
                 */
                final class DispatcherProvider implements ServiceProviderInterface
                {
                    public function register(DiInterface $di): void
                    {
                        // Not a static closure: the container binds each closure to itself,
                        // and a static closure gives a warning there.
                        $di->setShared('dispatcher', function (): Dispatcher {
                            $dispatcher = new Dispatcher();
                            $dispatcher->setDefaultNamespace('App\Tasks');

                            return $dispatcher;
                        });
                    }
                }

                PHP,
        ];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function flavors(): iterable
    {
        yield 'adr' => ['adr'];
        yield 'cli' => ['cli'];
        yield 'micro' => ['micro'];
        yield 'mvc' => ['mvc'];
    }

    /**
     * The engines of MVC that Micro does not have before its views.
     *
     * @return iterable<string, array{string}>
     */
    public static function microEnginesItDoesNotHave(): iterable
    {
        yield 'phtml' => ['phtml'];
        yield 'volt' => ['volt'];
    }

    /**
     * A copy from before #85 drops the templateEngine key of a Volt
     * project.
     *
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function oldVoltStubs(): iterable
    {
        yield 'config templateEngine' => ['project-config', 'templateEngine', []];
    }

    /**
     * The text around the part of each stub with a part, for each flavor: the
     * line before the part, the part, and the line after it. The ADR and MVC
     * text is the text of 2.0.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function partLines(): iterable
    {
        $web = [
            'project-compose'    => "    working_dir: /srv\n    ports:\n"
                . '      - "${APP_PORT:-8080}:8080"' . "\n    volumes:\n",
            'project-dockerfile' => "runs composer there.\nEXPOSE 8080\n\n"
                . 'CMD ["php", "-S", "0.0.0.0:8080", "-t", "public", ".htrouter.php"]' . "\n",
            'project-env'        => "PROJECT_PREFIX=my-app\nAPP_PORT=8080\n\n# Set these",
        ];
        $cli = [
            'project-compose'    => "    working_dir: /srv\n"
                . "    # A CLI project has no web server, so it publishes no port.\n    volumes:\n",
            'project-dockerfile' => "runs composer there.\n"
                . "# The container stays up, so that `docker compose exec` can run a task.\n"
                . 'CMD ["sleep", "infinity"]' . "\n",
            'project-env'        => "PROJECT_PREFIX=my-app\n"
                . "# A CLI project has no web server, so it has no port.\n\n# Set these",
        ];

        foreach ($web as $name => $lines) {
            yield 'adr ' . $name => ['adr', $name, $lines];
            yield 'micro ' . $name => ['micro', $name, $lines];
            yield 'mvc ' . $name => ['mvc', $name, $lines];
        }

        foreach ($cli as $name => $lines) {
            yield 'cli ' . $name => ['cli', $name, $lines];
        }
    }

    /**
     * A copy of project-readme that a team published with 2.0, with each
     * placeholder of the 2.0 stub of the flavor, and the text that it gives.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function readmeCopiesFrom20(): iterable
    {
        yield 'adr' => [
            'adr',
            "{{ project }} {{ port }} {{ documentRoot }} {{ source }} {{ front }} {{ actionPath }} {{ seed }}"
                . " {{ service }}\n",
            "my-app 8080 public src AppFront src/Action Get app\n",
        ];
        yield 'mvc' => [
            'mvc',
            "{{ project }} {{ port }} {{ documentRoot }} {{ source }} {{ front }} {{ providerPath }}"
                . " {{ controllerPath }} {{ baseFolder }} {{ seed }} {{ service }}\n{{ viewsRow }}",
            "my-app 8080 public src AppFront src/Providers src/Controllers Base IndexController app\n"
                . "| `themes/default/` | The views. `GET /` shows the view `index/index` in the layout `index` |\n",
        ];
    }

    /**
     * The README of each flavor (#187), byte for byte. The ADR and MVC text
     * is the text of 2.0.
     *
     * @return iterable<string, array{string, list<string>, string}>
     */
    public static function readmes(): iterable
    {
        // The front rows of Micro and MVC are longer than a line of code.
        $microFront = '| `src/AppFront.php` | The front: container, providers, routes, middleware.'
            . ' Add a provider in `providers()`, a handler in `routes()` |';
        $mvcFront   = '| `src/AppFront.php` | The front controller: container, providers, application.'
            . ' Add a provider in `providers()` |';

        yield 'adr' => [
            'adr',
            [],
            <<<'MD'
                # my-app

                A Phalcon ADR application.

                ## Run it

                With docker:

                    ./crest up
                    ./crest install

                With rootless docker, set `UID=0` and `GID=0` in `.env` first.

                With PHP and composer on the host:

                    composer install
                    crest serve

                Then open http://localhost:8080/.

                ## Layout

                | Path | Contents |
                |---|---|
                | `public/index.php` | The web entry point |
                | `src/AppFront.php` | The front controller: container, providers, application |
                | `src/Action/` | One class for each route. `GET /` is `src/Action/Get.php` |
                | `crest.php` | The crest configuration |

                ## Next steps

                These commands use the crest in `vendor/`, with the autoloader and the
                Phalcon of this project. On the host, a global crest passes them to it. With
                the docker runtime in `crest.php` (the default of `crest new`), it runs them
                in the `app` container:

                    crest make:action GET /hello
                    crest route:list

                Without a global crest, use `./crest`. It needs docker only, and it runs them
                in the `app` container:

                    ./crest make:action GET /hello
                    ./crest route:list

                MD,
        ];
        yield 'cli' => [
            'cli',
            [],
            <<<'MD'
                # my-app

                A Phalcon CLI application.

                ## Run it

                With docker:

                    ./crest up
                    ./crest install

                With rootless docker, set `UID=0` and `GID=0` in `.env` first.

                With PHP and composer on the host:

                    composer install
                    php cli.php main

                With docker, run a task in the `app` container:

                    docker compose exec app php cli.php main

                `php cli.php <task> <action> <params>` runs an action of a task. With no
                task or no action, it runs main.

                ## Layout

                | Path | Contents |
                |---|---|
                | `cli.php` | The entry point. It runs the task that the command line names |
                | `src/AppFront.php` | The front: container, providers, console. Add a provider in `providers()` |
                | `src/Providers/` | The providers of the services |
                | `src/Tasks/` | The tasks. `php cli.php main` runs `src/Tasks/MainTask.php` |
                | `crest.php` | The crest configuration |

                ## Next steps

                These commands use the crest in `vendor/`, with the autoloader and the
                Phalcon of this project. On the host, a global crest passes them to it. With
                the docker runtime in `crest.php` (the default of `crest new`), it runs them
                in the `app` container:

                    crest make:task Cleanup

                Without a global crest, use `./crest`. It needs docker only, and it runs them
                in the `app` container:

                    ./crest make:task Cleanup

                MD,
        ];
        yield 'micro' => [
            'micro',
            [],
            <<<MD
                # my-app

                A Phalcon Micro application.

                ## Run it

                With docker:

                    ./crest up
                    ./crest install

                With rootless docker, set `UID=0` and `GID=0` in `.env` first.

                With PHP and composer on the host:

                    composer install
                    crest serve

                Then open http://localhost:8080/.

                ## Layout

                | Path | Contents |
                |---|---|
                | `public/index.php` | The web entry point |
                {$microFront}
                | `src/Providers/` | The providers of the services |
                | `src/Handlers/` | The handlers. `GET /` is `src/Handlers/IndexHandler.php` |
                | `crest.php` | The crest configuration |

                ## Next steps

                These commands use the crest in `vendor/`, with the autoloader and the
                Phalcon of this project. On the host, a global crest passes them to it. With
                the docker runtime in `crest.php` (the default of `crest new`), it runs them
                in the `app` container:

                    crest make:handler Users

                Without a global crest, use `./crest`. It needs docker only, and it runs them
                in the `app` container:

                    ./crest make:handler Users

                MD,
        ];
        yield 'mvc' => [
            'mvc',
            [],
            <<<MD
                # my-app

                A Phalcon MVC application.

                ## Run it

                With docker:

                    ./crest up
                    ./crest install

                With rootless docker, set `UID=0` and `GID=0` in `.env` first.

                With PHP and composer on the host:

                    composer install
                    crest serve

                Then open http://localhost:8080/.

                ## Layout

                | Path | Contents |
                |---|---|
                | `public/index.php` | The web entry point |
                {$mvcFront}
                | `src/Providers/` | The providers of the services |
                | `src/Controllers/` | The controllers. `GET /` is `src/Controllers/IndexController.php` |
                | `src/Controllers/Base/` | The base of the controllers. crest writes it; do not edit it |
                | `themes/default/` | The views. `GET /` shows the view `index/index` in the layout `index` |
                | `crest.php` | The crest configuration |

                ## Next steps

                These commands use the crest in `vendor/`, with the autoloader and the
                Phalcon of this project. On the host, a global crest passes them to it. With
                the docker runtime in `crest.php` (the default of `crest new`), it runs them
                in the `app` container:

                    crest make:controller Users

                Without a global crest, use `./crest`. It needs docker only, and it runs them
                in the `app` container:

                    ./crest make:controller Users

                MD,
        ];
        yield 'mvc, no views' => [
            'mvc',
            ['--template-engine', 'none'],
            <<<MD
                # my-app

                A Phalcon MVC application.

                ## Run it

                With docker:

                    ./crest up
                    ./crest install

                With rootless docker, set `UID=0` and `GID=0` in `.env` first.

                With PHP and composer on the host:

                    composer install
                    crest serve

                Then open http://localhost:8080/.

                ## Layout

                | Path | Contents |
                |---|---|
                | `public/index.php` | The web entry point |
                {$mvcFront}
                | `src/Providers/` | The providers of the services |
                | `src/Controllers/` | The controllers. `GET /` is `src/Controllers/IndexController.php` |
                | `src/Controllers/Base/` | The base of the controllers. crest writes it; do not edit it |
                | `crest.php` | The crest configuration |

                ## Next steps

                These commands use the crest in `vendor/`, with the autoloader and the
                Phalcon of this project. On the host, a global crest passes them to it. With
                the docker runtime in `crest.php` (the default of `crest new`), it runs them
                in the `app` container:

                    crest make:controller Users

                Without a global crest, use `./crest`. It needs docker only, and it runs them
                in the `app` container:

                    ./crest make:controller Users

                MD,
        ];
    }

    /**
     * The project stubs that all flavors share (#187), each with a part that
     * the list of the flavor names: the main stub, its placeholder, and its
     * part.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function stubsWithAPart(): iterable
    {
        yield 'compose' => ['project-compose', 'composePorts', 'project-compose-ports'];
        yield 'dockerfile' => ['project-dockerfile', 'dockerfileCommand', 'project-dockerfile-command'];
        yield 'env' => ['project-env', 'envPort', 'project-env-port'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unusablePhpVersions(): iterable
    {
        // Each one passes version_compare(), but no `php:<version>-cli` image
        // has that tag.
        yield 'leading zero in the major' => ['08.4'];
        yield 'leading zero in the minor' => ['8.01'];
        yield 'trailing newline' => ["8.4\n"];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function variants(): iterable
    {
        yield 'v5' => ['v5'];
        yield 'v6' => ['v6'];
    }

    public function testABadNewKeyInASharedCopyNamesTheSharedCopy(): void
    {
        // stub:publish puts project-config into the shared folder. The error
        // names the copy that new used, not a copy in the adr folder.
        $this->publishSteps(['composer install'], 'shared');

        $status = $this->runCommand(['my-app']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            'fix ' . StubPaths::overridePath($this->root, 'shared/project-config') . ' and run new again',
            $this->readStderr()
        );
    }

    public function testABadNewKeyStopsBeforeTheFirstCommand(): void
    {
        // Entry 1 names a program that does not exist. If it ran, the error
        // would be 'was not found'. new checks the whole key first. The error
        // names the stub, because a change to the written crest.php does
        // nothing.
        $this->publishSteps([['crest-no-such-program'], 'composer install']);

        $status = $this->runCommand(['my-app']);
        $target = $this->root . '/my-app';

        $this->assertSame(1, $status);
        $this->assertSame('Created ' . $target . '/' . PHP_EOL . PHP_EOL, $this->readStdout());
        $this->assertSame(
            'crest: ' . $target . "/crest.php: 'new' entry 2 in crest.php must be a list of strings, "
            . "e.g. ['crest', 'up']; the files in " . $target . '/ stay; fix '
            . StubPaths::overridePath($this->root, 'mvc/project-config') . ' and run new again with --force'
            . PHP_EOL,
            $this->readStderr()
        );
        $this->assertFileExists($target . '/composer.json');
    }

    public function testACliFolderCopyWinsOverASharedCopy(): void
    {
        // A copy in cli/ of the project wins for CLI (step 1 of the lookup),
        // so a team can change a shared stub for one flavor.
        mkdir(dirname(StubPaths::overridePath($this->root, 'shared/project-compose')), 0o775, true);
        mkdir(dirname(StubPaths::overridePath($this->root, 'cli/project-compose')), 0o775, true);

        foreach (self::stubsWithAPart() as [$name]) {
            copy(
                StubPaths::packagedPath(Paths::stubs(), 'shared/' . $name),
                StubPaths::overridePath($this->root, 'shared/' . $name)
            );
            file_put_contents(
                StubPaths::overridePath($this->root, 'cli/' . $name),
                file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'shared/' . $name)) . "# the cli copy\n"
            );
        }

        $status = $this->runCommand(['my-app', '--flavor', 'cli']);

        $this->assertSame(0, $status, $this->readStderr());

        foreach (self::stubsWithAPart() as [$name]) {
            $this->assertStringContainsString("# the cli copy\n", $this->read(ProjectFiles::FILES[$name]), $name);
        }
    }

    public function testACliProjectAsksNoTemplateEngine(): void
    {
        // Flavor, namespace, PHP version, Phalcon version, runtime, service,
        // database.
        $this->answers("cli\n\n\n\n\n\n\n");

        $this->assertSame(0, $this->runCommand(['my-app'], true));
        $this->assertStringStartsWith(
            'Flavor (mvc, adr, cli, micro) [mvc]: Root namespace [App]: ',
            $this->readStderr()
        );
        $this->assertStringContainsString("'flavor'    => 'cli',", $this->read('crest.php'));
    }

    public function testACliProjectGetsEveryFile(): void
    {
        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', 'cli']));

        $this->assertSame(
            [
                '.env',
                '.gitignore',
                'README.md',
                'cli.php',
                'composer.json',
                'crest',
                'crest.php',
                'docker-compose.yml',
                'resources/docker/Dockerfile',
                'src/AppFront.php',
                'src/Providers/DispatcherProvider.php',
                'src/Tasks/MainTask.php',
            ],
            $this->writtenFiles()
        );
    }

    public function testACliProjectHasNoWebLine(): void
    {
        // A CLI project has no web server: no port and no serve.
        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', 'cli']));

        foreach ($this->writtenFiles() as $path) {
            $contents = $this->read($path);

            $this->assertStringNotContainsString('8080', $contents, $path);
            $this->assertStringNotContainsString('APP_PORT', $contents, $path);
            $this->assertDoesNotMatchRegularExpression('/\bserve\b/', $contents, $path);
        }
    }

    public function testACliProjectStatesTheCliPaths(): void
    {
        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', 'cli']));

        $config = $this->read('crest.php');

        $this->assertStringContainsString("'flavor'    => 'cli',", $config);
        $this->assertStringContainsString("        'model'    => 'src/Models',\n", $config);
        $this->assertStringContainsString("        'provider' => 'src/Providers',\n", $config);
        $this->assertStringContainsString("        'task'     => 'src/Tasks',\n", $config);
    }

    public function testAConfigCopyWithAFixedFlavorStopsNewAfterTheWrite(): void
    {
        // A shared copy that a team edited: the flavor is fixed, not the
        // placeholder. The written crest.php then names the wrong flavor.
        $override = $this->publishConfig('shared', "'{{ flavor }}'", "'adr'");

        $status = $this->runCommand(['my-app', '--flavor', 'mvc']);
        $target = $this->root . '/my-app';

        $this->assertSame(1, $status);
        $this->assertSame(
            'crest: ' . $target . "/crest.php: the flavor is 'adr', not 'mvc'; keep 'flavor' => '{{ flavor }}' "
            . 'in the stub; the files in ' . $target . '/ stay; fix ' . $override
            . ' and run new again with --force' . PHP_EOL,
            $this->readStderr()
        );
        $this->assertFileExists($target . '/crest.php');
    }

    public function testAConfigCopyWithoutAFlavorKeyIsAnMvcProject(): void
    {
        // crest reads a crest.php with no flavor key as mvc.
        $this->publishConfig('mvc', "    'flavor'    => '{{ flavor }}',\n", '');

        $this->assertSame(0, $this->runCommand(['my-app']));
        $this->assertStringNotContainsString("'flavor'", $this->read('crest.php'));
    }

    /**
     * @dataProvider flavors
     */
    public function testACopyOfAReadmePartReachesOnlyItsFlavors(string $flavor): void
    {
        // The lists of ADR and MVC name the shared run part. CLI has its own.
        $override = StubPaths::overridePath($this->root, 'shared/project-readme-run');

        mkdir(dirname($override), 0o775, true);
        file_put_contents($override, "    crest serve\n\nthe shared run part\n");

        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', $flavor]), $this->readStderr());
        $this->assertSame('cli' !== $flavor, str_contains($this->read('README.md'), 'the shared run part'));
    }

    public function testACopyOfTheWebPartDoesNotReachACliProject(): void
    {
        // The list of CLI names its own part, so a copy of the web part that a
        // team published for ADR and MVC is not the text of CLI.
        mkdir(dirname(StubPaths::overridePath($this->root, 'shared/project-env-port')), 0o775, true);

        foreach (self::stubsWithAPart() as [, , $part]) {
            file_put_contents(StubPaths::overridePath($this->root, 'shared/' . $part), "# the web part\n");
        }

        $status = $this->runCommand(['my-app', '--flavor', 'cli']);

        $this->assertSame(0, $status, $this->readStderr());

        foreach (self::stubsWithAPart() as [$name, , $part]) {
            $contents = $this->read(ProjectFiles::FILES[$name]);

            $this->assertStringNotContainsString('# the web part', $contents, $name);
            $this->assertStringContainsString(
                (string) file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'cli/' . $part)),
                $contents,
                $name
            );
        }
    }

    public function testACorrectSharedConfigCopyGivesTheChosenFlavor(): void
    {
        $this->publishConfig('shared', '', '');

        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', 'mvc']));
        $this->assertStringContainsString("'flavor'    => 'mvc',", $this->read('crest.php'));
    }

    public function testACrestPhpThatDoesNotParseStopsAfterTheWrite(): void
    {
        // new reads crest.php back for its `new` key. A published copy that
        // PHP cannot parse stops new here, not in a later command.
        $override = StubPaths::overridePath($this->root, 'adr/project-config');

        mkdir(dirname($override), 0o775, true);
        file_put_contents($override, "<?php\n\nreturn [\n");

        $status = $this->runCommand(['my-app', '--flavor', 'adr']);
        $target = $this->root . '/my-app';

        $this->assertSame(1, $status);
        $this->assertSame(
            'crest: ' . $target . "/crest.php: Unclosed '[' on line 3; the files in " . $target . '/ stay; fix '
            . $override . ' and run new again with --force' . PHP_EOL,
            $this->readStderr()
        );
        $this->assertFileExists($target . '/crest.php');
    }

    public function testAMicroProjectAsksNoTemplateEngine(): void
    {
        // Flavor, namespace, PHP version, Phalcon version, runtime, service,
        // database. none is the only engine of Micro (#17).
        $this->answers("micro\n\n\n\n\n\n\n");

        $this->assertSame(0, $this->runCommand(['my-app'], true));
        $this->assertStringStartsWith(
            'Flavor (mvc, adr, cli, micro) [mvc]: Root namespace [App]: ',
            $this->readStderr()
        );
        $this->assertStringContainsString("'flavor'    => 'micro',", $this->read('crest.php'));
    }

    public function testAMicroProjectGetsEveryFile(): void
    {
        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', 'micro']));

        $this->assertSame(
            [
                '.env',
                '.gitignore',
                '.htrouter.php',
                'README.md',
                'composer.json',
                'crest',
                'crest.php',
                'docker-compose.yml',
                'public/index.php',
                'resources/docker/Dockerfile',
                'src/AppFront.php',
                'src/Handlers/IndexHandler.php',
                'src/Providers/UrlProvider.php',
            ],
            $this->writtenFiles()
        );
    }

    public function testAMicroProjectStatesTheMicroPaths(): void
    {
        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', 'micro']));

        $config = $this->read('crest.php');

        $this->assertStringContainsString("'flavor'    => 'micro',", $config);
        $this->assertStringContainsString("        'handler'    => 'src/Handlers',\n", $config);
        $this->assertStringContainsString("        'middleware' => 'src/Middleware',\n", $config);
        $this->assertStringContainsString("        'model'      => 'src/Models',\n", $config);
        $this->assertStringContainsString("        'provider'   => 'src/Providers',\n", $config);
        // The engine none writes no views, as for MVC (#83).
        $this->assertStringContainsString("        'views'      => false,\n", $config);
    }

    /**
     * @dataProvider microEnginesItDoesNotHave
     */
    public function testAMicroProjectStopsForAnEngineThatItDoesNotHave(string $engine): void
    {
        $status = $this->runCommand(['my-app', '--flavor', 'micro', '--template-engine', $engine]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            "unknown template engine '" . $engine . "'; expected none",
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testAMicroProjectTakesTheEngineNoneInAnyCase(): void
    {
        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', 'micro', '--template-engine', 'NONE']));
        $this->assertFileExists($this->root . '/my-app/src/Handlers/IndexHandler.php');
    }

    public function testAMicroProjectWithALongNamespaceKeepsTheLinesOfItsFrontShort(): void
    {
        // PSR-12 asks for 120 columns at most. The line of each handler in
        // routes() has the namespace of the handlers.
        $status = $this->runCommand(
            ['my-app', '--flavor', 'micro', '--namespace', 'Acme\\Billing\\Payments\\Gateway']
        );

        $this->assertSame(0, $status);

        foreach (explode("\n", $this->read('src/AppFront.php')) as $line) {
            $this->assertLessThanOrEqual(120, strlen($line), $line);
        }
    }

    public function testAMissingProgramStopsTheList(): void
    {
        $this->publishSteps([['crest-no-such-program']]);

        $status = $this->runCommand(['my-app']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            "crest: 'crest-no-such-program' was not found; install it or add it to the PATH",
            $this->readStderr()
        );
        $this->assertFileExists($this->root . '/my-app/composer.json');
    }

    public function testANamespacedRootReachesEveryFile(): void
    {
        $status = $this->runCommand(['my-app', '--flavor', 'adr', '--namespace', 'Acme\\Shop']);

        $this->assertSame(0, $status);
        $this->assertSame(['psr-4' => ['Acme\\Shop\\' => 'src/']], $this->composer()['autoload']);
        $this->assertStringContainsString("'namespace' => 'Acme\\Shop',", $this->read('crest.php'));
        $this->assertStringContainsString(
            "'bootstrap' => Acme\\Shop\\AppFront::class,",
            $this->read('crest.php')
        );
        $this->assertStringContainsString("use Acme\\Shop\\AppFront;\n", $this->read('public/index.php'));
        $this->assertStringContainsString("namespace Acme\\Shop;\n", $this->read('src/AppFront.php'));
        $this->assertStringContainsString(
            "->setBaseNamespace('Acme\\Shop\\Action')",
            $this->read('src/AppFront.php')
        );
        $this->assertStringContainsString(
            "namespace Acme\\Shop\\Action;\n",
            $this->read('src/Action/Get.php')
        );
    }

    public function testAnEmptyDirectoryOptionMeansTheWorkingDirectory(): void
    {
        // `--directory="$DIR"` with an unset variable. As with every other
        // option, empty reads as absent. Not: the project in the filesystem
        // root.
        $status = $this->runInWorkingDirectory(['my-app', '--directory=']);

        $this->assertSame(0, $status);
        $this->assertFileExists($this->root . '/my-app/composer.json');
        $this->assertStringStartsWith('Created my-app/' . PHP_EOL, $this->readStdout());
    }

    public function testAnEmptyExistingDirectoryIsUsed(): void
    {
        mkdir($this->root . '/my-app');

        $status = $this->runCommand(['my-app']);

        $this->assertSame(0, $status);
        $this->assertFileExists($this->root . '/my-app/composer.json');
    }

    public function testAnEmptyPhalconVersionIsRejected(): void
    {
        // The rule refuses an empty value too.
        $status = $this->runCommand(['my-app', '--phalcon=']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("unknown phalcon ''; expected v5 or v6", $this->readStderr());
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testAnMvcCopyOfTheDispatcherInTheSharedFolderStopsACliProject(): void
    {
        // CLI has no namespace of controllers, so it never gets the dispatcher
        // of MVC.
        $copy = $this->publishOldDispatcher('shared');

        $this->assertSame(1, $this->runCommand(['my-app', '--flavor', 'cli']));
        $this->assertStringContainsString(
            $copy . ' has no value for {{ controllerNamespace }}',
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testAnMvcFolderCopyOfTheUrlProviderStillReachesAnMvcProject(): void
    {
        // The url provider is a shared stub (#17). A copy that a team put in
        // mvc/ before is step 1 of the lookup for MVC.
        $copy = StubPaths::overridePath($this->root, 'mvc/project-provider-url');

        mkdir(dirname($copy), 0o775, true);
        file_put_contents($copy, "<?php\n\n// the mvc copy of the url provider\n");

        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', 'mvc']), $this->readStderr());
        $this->assertStringContainsString(
            '// the mvc copy of the url provider',
            $this->read('src/Providers/UrlProvider.php')
        );
    }

    public function testAnMvcProjectGetsEveryFile(): void
    {
        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', 'mvc']));

        $prefix = $this->root . '/my-app/';
        $files  = [];

        /** @var SplFileInfo $file */
        foreach (
            new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($prefix, FilesystemIterator::SKIP_DOTS)
            ) as $file
        ) {
            // The names with '/' on each OS.
            $files[] = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($prefix)));
        }

        sort($files);

        $this->assertSame(
            [
                '.env',
                '.gitignore',
                '.htrouter.php',
                'README.md',
                'composer.json',
                'crest',
                'crest.php',
                'docker-compose.yml',
                'public/index.php',
                'resources/docker/Dockerfile',
                'src/AppFront.php',
                'src/Controllers/Base/CrestControllerBase.php',
                'src/Controllers/IndexController.php',
                'src/Providers/DispatcherProvider.php',
                'src/Providers/UrlProvider.php',
                'src/Providers/ViewProvider.php',
                'themes/default/index.phtml',
                'themes/default/index/index.phtml',
            ],
            $files
        );
    }

    /**
     * @dataProvider stubsWithAPart
     */
    public function testAnOldCopyOfAStubWithAPartStillWorksForMvc(string $name, string $placeholder, string $part): void
    {
        // A copy from 2.0 has the web lines where the part is now. A project
        // with the web values renders them as in 2.0.
        $copy = $this->publishOldCopy($name, $placeholder, $part);

        file_put_contents($copy, file_get_contents($copy) . "# the copy of 2.0\n");

        $this->assertSame(0, $this->runCommand(['my-app']), $this->readStderr());

        $contents = $this->read(ProjectFiles::FILES[$name]);

        $this->assertStringContainsString('# the copy of 2.0', $contents);
        $this->assertStringContainsString('8080', $contents);
    }

    /**
     * @dataProvider stubsWithAPart
     */
    public function testAnOldCopyOfAStubWithAPartStopsACliProject(string $name, string $placeholder, string $part): void
    {
        // A CLI project has no web values: it needs the placeholder of the
        // part.
        $copy = $this->publishOldCopy($name, $placeholder, $part);

        $this->assertSame(1, $this->runCommand(['my-app', '--flavor', 'cli']));
        $this->assertSame(
            'crest: the published stub ' . $copy . ' has no {{ ' . $placeholder . ' }}; publish it again with '
            . 'crest stub:publish ' . $name . ' --flavor=cli --force, and make your changes in it again' . PHP_EOL,
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testAnOldMvcCopyOfTheDispatcherStillWorks(): void
    {
        // A copy from 2.0 in mvc/ has {{ controllerNamespace }}: MVC keeps
        // the value.
        $this->publishOldDispatcher('mvc');

        $this->assertSame(0, $this->runCommand(['my-app']), $this->readStderr());

        $contents = $this->read('src/Providers/DispatcherProvider.php');

        $this->assertStringContainsString(
            " * The copy of 2.0. It finds the controllers in App\\Controllers.\n",
            $contents
        );
        $this->assertStringContainsString(
            "            \$dispatcher->setDefaultNamespace('App\\Controllers');\n",
            $contents
        );
    }

    public function testAnOldPublishedConfigStubStopsBeforeAnyWrite(): void
    {
        // A copy from before the runtime key. Without the stop, crest.php
        // has no runtime, and the runtime answer is lost.
        $override = StubPaths::overridePath($this->root, 'adr/project-config');

        mkdir(dirname($override), 0o775, true);
        file_put_contents(
            $override,
            "<?php\n\nreturn [\n    'namespace' => '{{ namespace }}',\n"
            . "    'paths'     => ['action' => '{{ actionPath }}'],\n];\n"
        );

        $status = $this->runCommand(['my-app', '--flavor', 'adr']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString($override . ' has no value for {{ actionPath }}', $this->readStderr());
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testAnOldPublishedFrontStillWorksForAProjectWithViews(): void
    {
        $this->publishWithout('mvc', 'project-front', 'implicitView');

        $this->assertSame(0, $this->runCommand(['my-app']));
        $this->assertStringContainsString(
            '(new Application($this->boot()))->handle($uri);',
            $this->read('src/AppFront.php')
        );
    }

    public function testAnOldPublishedFrontStopsAProjectWithNoViews(): void
    {
        // A copy from before #83 has no {{ implicitView }}: the project would
        // need a view service that it does not have.
        $copy = $this->publishWithout('mvc', 'project-front', 'implicitView');

        $this->assertSame(1, $this->runCommand(['my-app', '--template-engine', 'none']));
        $this->assertSame(
            'crest: the published stub ' . $copy . ' has no {{ implicitView }}; publish it again with '
            . 'crest stub:publish project-front --flavor=mvc --force, and make your changes in it again' . PHP_EOL,
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    /**
     * @dataProvider oldVoltStubs
     *
     * @param list<string> $options
     */
    public function testAnOldPublishedStubStopsAVoltProject(string $name, string $placeholder, array $options): void
    {
        // A shared stub, where stub:publish puts it.
        $copy = $this->publishWithout('shared', $name, $placeholder);

        $this->assertSame(1, $this->runCommand(['my-app', '--template-engine', 'volt', ...$options]));
        $this->assertSame(
            'crest: the published stub ' . $copy . ' has no {{ ' . $placeholder . ' }}; publish it again with '
            . 'crest stub:publish ' . $name . ' --flavor=mvc --force, and make your changes in it again' . PHP_EOL,
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testANonEmptyDirectoryIsRefused(): void
    {
        mkdir($this->root . '/my-app');
        file_put_contents($this->root . '/my-app/notes.txt', 'mine');

        $status = $this->runCommand(['my-app']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            $this->root . '/my-app exists and is not empty; pass --force to write into it',
            $this->readStderr()
        );
        $this->assertFileDoesNotExist($this->root . '/my-app/composer.json');
    }

    public function testAnOptionSkipsItsQuestion(): void
    {
        // No runtime option and no database option are given, so only the
        // runtime questions and the database question are asked.
        $this->answers("docker\nweb\n\n");

        $status = $this->runCommand(
            ['my-app', '--flavor', 'adr', '--namespace', 'Acme', '--php', '8.2', '--phalcon', 'v6'],
            true
        );

        $this->assertSame(0, $status);
        $this->assertStringNotContainsString('Root namespace', $this->readStderr());
        $this->assertStringContainsString(
            "'runtime'   => ['type' => 'docker', 'service' => 'web'],",
            $this->read('crest.php')
        );
        $this->assertStringContainsString("\n  web:\n", $this->read('docker-compose.yml'));
    }

    public function testAnUnknownFlavorIsRejected(): void
    {
        $status = $this->runCommand(['my-app', '--flavor', 'api']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("unknown flavor 'api'; expected mvc, adr, cli or micro", $this->readStderr());
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testAnUnknownPhalconInADirectCallIsAProgrammingError(): void
    {
        // Only the kernel applies the rules. A direct call skips them, so the
        // command finds the unknown version itself.
        $this->expectException(PhalconNotChecked::class);
        $this->expectExceptionMessage("phalcon 'v7' was not checked; new runs through the kernel");

        $this->handleDirectly(new NewCommand(), ['my-app', '--phalcon=v7', '--directory=' . $this->root]);
    }

    public function testAnUnknownPhalconVersionIsRejected(): void
    {
        $status = $this->runCommand(['my-app', '--phalcon', 'v7']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            "unknown phalcon 'v7'; expected v5 or v6",
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testAnUnknownRuntimeIsRejected(): void
    {
        $status = $this->runCommand(['my-app', '--runtime', 'podman']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("unknown runtime 'podman'; expected host or docker", $this->readStderr());
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testAnUnknownTemplateEngineIsRejected(): void
    {
        $status = $this->runCommand(['my-app', '--flavor', 'mvc', '--template-engine', 'twig']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            "unknown template engine 'twig'; expected phtml or volt or none",
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testAnUnusableAnswerIsAskedAgain(): void
    {
        $this->answers("\n\n1bad\nShop\n\n\n\n\n\n");

        $this->assertSame(0, $this->runCommand(['my-app'], true));
        $this->assertStringContainsString("'1bad' is not a usable namespace", $this->readStderr());
        $this->assertStringContainsString("'namespace' => 'Shop',", $this->read('crest.php'));
    }

    public function testAnUnusableNamespaceIsRejected(): void
    {
        $status = $this->runCommand(['my-app', '--namespace', 'my-app']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            "'my-app' is not a usable namespace; expected something like 'App' or 'Acme\\Shop'",
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    /**
     * @dataProvider unusablePhpVersions
     */
    public function testAnUnusablePhpVersionIsRejected(string $version): void
    {
        $status = $this->runCommand(['my-app', '--php', $version]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            // The line end inside the value is PHP_EOL too.
            sprintf("'%s' is not a PHP version; expected major.minor, e.g. 8.4", str_replace("\n", PHP_EOL, $version)),
            $this->readStderr()
        );
    }

    public function testAnUnusableServiceIsRejected(): void
    {
        $status = $this->runCommand(['my-app', '--service', 'bad!']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("'bad!' is not a usable service name", $this->readStderr());
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testAPhpVersionBelowTheFloorIsRejected(): void
    {
        $status = $this->runCommand(['my-app', '--php', '8.1']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            'PHP 8.1 is too old; crest needs 8.2 or later',
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testAPhpVersionWithAPatchIsRejected(): void
    {
        $status = $this->runCommand(['my-app', '--php', '8.4.1']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            "'8.4.1' is not a PHP version; expected major.minor, e.g. 8.4",
            $this->readStderr()
        );
    }

    public function testAProjectNameMustStartWithALetterOrDigit(): void
    {
        $status = $this->runCommand(['_app']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            "'_app' is not a usable project name; expected letters, digits, '-' and '_', "
            . 'starting with a letter or digit',
            $this->readStderr()
        );
    }

    public function testAProjectNameThatIsAPathIsRejected(): void
    {
        $status = $this->runCommand(['../elsewhere']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            "'../elsewhere' is not a usable project name",
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist(dirname($this->root) . '/elsewhere');
    }

    public function testAProjectNameWithATrailingNewlineIsRejected(): void
    {
        $status = $this->runCommand(["my-app\n"]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("'my-app" . PHP_EOL . "' is not a usable project name", $this->readStderr());
    }

    public function testAProjectStubFromStubPublishIsUsed(): void
    {
        // stub:publish must write where `new` reads, with the same
        // --directory. That directory is not a project: it has no crest.php
        // and no composer.json.
        $directory = $this->root . '/work';

        mkdir($directory);

        $published = $this->runThroughKernel(
            'stub:publish',
            PublishCommand::class,
            ['project-readme', '--directory', $directory]
        );

        $this->assertSame(0, $published);

        file_put_contents(StubPaths::overridePath($directory, 'shared/project-readme'), "custom {{ project }}\n");

        $status = $this->runThroughKernel('new', NewCommand::class, ['my-app', '--directory', $directory]);

        $this->assertSame(0, $status);
        $this->assertSame("custom my-app\n", (string) file_get_contents($directory . '/my-app/README.md'));
    }

    public function testAPublishedLauncherIsExecutable(): void
    {
        if ('Windows' === PHP_OS_FAMILY) {
            $this->markTestSkipped('Windows has no executable mode');
        }

        $override = StubPaths::overridePath($this->root, 'adr/project-launcher');

        mkdir(dirname($override), 0o775, true);
        file_put_contents($override, "#!/bin/sh\n\necho {{ service }}\n");

        $status = $this->runCommand(['my-app', '--flavor', 'adr']);

        $this->assertSame(0, $status);
        $this->assertSame("#!/bin/sh\n\necho app\n", $this->read('crest'));
        $this->assertSame(0o755, fileperms($this->root . '/my-app/crest') & 0o777);
    }

    public function testAPublishedProjectStubInTheParentDirectoryIsUsed(): void
    {
        $override = StubPaths::overridePath($this->root, 'adr/project-readme');

        mkdir(dirname($override), 0o775, true);
        file_put_contents($override, "custom {{ project }}\n");

        $status = $this->runCommand(['my-app', '--flavor', 'adr']);

        $this->assertSame(0, $status);
        $this->assertSame("custom my-app\n", $this->read('README.md'));
    }

    /**
     * @dataProvider flavors
     */
    public function testAPublishedSharedReadmeReachesEachFlavor(string $flavor): void
    {
        $override = StubPaths::overridePath($this->root, 'shared/project-readme');

        mkdir(dirname($override), 0o775, true);
        file_put_contents($override, "shared {{ project }}\n");

        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', $flavor]), $this->readStderr());
        $this->assertSame("shared my-app\n", $this->read('README.md'));
    }

    public function testAPublishedSharedStubReachesACliProject(): void
    {
        // All flavors share the main stub, so a shared copy that a team
        // published changes CLI too.
        mkdir(dirname(StubPaths::overridePath($this->root, 'shared/project-compose')), 0o775, true);

        foreach (self::stubsWithAPart() as [$name]) {
            file_put_contents(
                StubPaths::overridePath($this->root, 'shared/' . $name),
                file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'shared/' . $name)) . "# the shared copy\n"
            );
        }

        $status = $this->runCommand(['my-app', '--flavor', 'cli']);

        $this->assertSame(0, $status, $this->readStderr());

        foreach (self::stubsWithAPart() as [$name]) {
            $this->assertStringContainsString('# the shared copy', $this->read(ProjectFiles::FILES[$name]), $name);
        }
    }

    public function testAPublishedStubWithAnUnknownPlaceholderStopsBeforeAnyWrite(): void
    {
        // project-front renders last. Without the render pass before the first
        // write, the files before it are already on disk when it fails.
        $override = StubPaths::overridePath($this->root, 'adr/project-front');

        mkdir(dirname($override), 0o775, true);
        file_put_contents($override, "{{ old }}\n");

        $status = $this->runCommand(['my-app', '--flavor', 'adr']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString($override . ' has no value for {{ old }}', $this->readStderr());
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testAPublishedStubWithLiteralsStillWorks(): void
    {
        // A copy published before the layout placeholders existed. `new`
        // reads overrides from the directory that the project goes into.
        $path = StubPaths::overridePath($this->root, 'adr/' . Stub::PROJECT_PREFIX . 'env');

        mkdir(dirname($path), 0o775, true);
        file_put_contents($path, "APP_PORT=8080\n");

        $status = $this->runCommand(['my-app', '--flavor', 'adr']);

        $this->assertSame(0, $status);
        $this->assertSame("APP_PORT=8080\n", $this->read('.env'));
    }

    /**
     * @dataProvider readmeCopiesFrom20
     */
    public function testAReadmeCopyFrom20StillRenders(string $flavor, string $copy, string $readme): void
    {
        // A copy that a team published with 2.0 is in the folder of its
        // flavor (step 1). Each placeholder of the 2.0 stub still has a value.
        $override = StubPaths::overridePath($this->root, $flavor . '/project-readme');

        mkdir(dirname($override), 0o775, true);
        file_put_contents($override, $copy);

        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', $flavor]), $this->readStderr());
        $this->assertSame($readme, $this->read('README.md'));
    }

    public function testAStepRunsForRealAndPassesOnItsStatus(): void
    {
        // The kernel creates the command with its default runner, ShellRunner.
        // The step prints nothing, so the output of the test run stays clean.
        $this->publishSteps([[PHP_BINARY, '-r', 'exit(3);']]);

        $status = $this->runCommand(['my-app']);

        $this->assertSame(3, $status);
        $this->assertStringContainsString('failed with exit status 3', $this->readStderr());
    }

    public function testATargetThatIsAFileIsRefused(): void
    {
        file_put_contents($this->root . '/my-app', 'not a directory');

        $status = $this->runCommand(['my-app']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            $this->root . '/my-app exists and is not a directory',
            $this->readStderr()
        );
    }

    public function testATemplateEngineErrorComesBeforeTheOtherQuestions(): void
    {
        // The flavor and the engine come first: a refused engine asks no
        // more questions.
        $this->answers("adr\n\n\n\n\n\n");

        $status = $this->runCommand(['my-app', '--template-engine', 'phtml'], true);

        $this->assertSame(1, $status);
        $this->assertStringStartsWith('Flavor (mvc, adr, cli, micro) [mvc]: ', $this->readStderr());
        $this->assertStringNotContainsString('Root namespace', $this->readStderr());
    }

    public function testATemplateEngineForAnAdrProjectIsRejected(): void
    {
        $status = $this->runCommand(['my-app', '--flavor', 'adr', '--template-engine', 'phtml']);

        $this->assertSame(1, $status);
        $this->assertStringContainsString(
            "the 'adr' flavor has no views; remove --template-engine",
            $this->readStderr()
        );
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testAV6DockerfileKeepsTheV5ConstraintInItsComments(): void
    {
        // The v5 lines are comments in a v6 project. They must still name the
        // extension that v5 needs, for a switch back to v5.
        $this->runCommand(['my-app', '--phalcon=v6']);

        $this->assertStringContainsString(
            '# pie install --no-interaction phalcon/cphalcon:^5.24.1',
            $this->read('resources/docker/Dockerfile')
        );
    }

    public function testAWordWithASpaceIsShownInQuotes(): void
    {
        $this->publishSteps([['php', '-r', 'echo 1;']]);

        $this->runWith(new FakeRunner());

        // escapeshellarg() quotes with " on Windows.
        $quoted = 'Windows' === PHP_OS_FAMILY ? '"echo 1;"' : "'echo 1;'";

        $this->assertStringContainsString('Running: php -r ' . $quoted . PHP_EOL, $this->readStdout());
    }

    public function testComposerJsonRequiresTheExtensionByDefault(): void
    {
        $this->runCommand(['my-app']);

        $this->assertSame(
            [
                'type'        => 'project',
                'require'     => ['php' => '>=8.4', 'ext-phalcon' => '^5.24.1'],
                'require-dev' => ['phalcon/crest' => '^2.1'],
                'autoload'    => ['psr-4' => ['App\\' => 'src/']],
                'config'      => ['sort-packages' => true],
            ],
            $this->composer()
        );
    }

    public function testComposerJsonRequiresThePackageForV6(): void
    {
        $this->runCommand(['my-app', '--phalcon', 'v6']);

        $this->assertSame(
            ['php' => '>=8.4', 'phalcon/phalcon' => '^6.0'],
            $this->composer()['require']
        );
    }

    public function testDefinitionDescribesEachFlavor(): void
    {
        $this->assertSame('Create an ADR, CLI, Micro or MVC project', (new NewCommand())->define()->getDescription());
    }

    public function testDefinitionNamesItselfNew(): void
    {
        $this->assertSame('new', (new NewCommand())->define()->getName());
    }

    /**
     * @dataProvider dispatchers
     */
    public function testEachFlavorGetsItsDispatcher(string $flavor, string $dispatcher): void
    {
        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', $flavor]), $this->readStderr());
        $this->assertSame($dispatcher, $this->read('src/Providers/DispatcherProvider.php'));
    }

    /**
     * @dataProvider partLines
     */
    public function testEachFlavorGetsItsPart(string $flavor, string $name, string $lines): void
    {
        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', $flavor]), $this->readStderr());
        $this->assertStringContainsString($lines, $this->read(ProjectFiles::FILES[$name]));
    }

    /**
     * @dataProvider readmes
     *
     * @param list<string> $options
     */
    public function testEachFlavorGetsItsReadme(string $flavor, array $options, string $readme): void
    {
        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', $flavor, ...$options]), $this->readStderr());
        $this->assertSame($readme, $this->read('README.md'));
    }

    public function testEachRunningLineComesBeforeItsCommand(): void
    {
        // The output of a step goes directly to the terminal. Thus new must
        // write the Running: line before the step runs, and no line for a
        // step after a failure.
        $this->publishSteps([['composer', 'validate'], ['composer', 'install'], ['crest', 'up']]);

        $runner = new class ($this->readStdout(...)) implements Runner {
            /** @var list<string> What stdout holds at each call. */
            public array $seen = [];

            /**
             * @param Closure(): string $stdout
             */
            public function __construct(private readonly Closure $stdout)
            {
            }

            public function run(array $command, ?string $directory = null, array $environment = []): int
            {
                $this->seen[] = ($this->stdout)();

                return 1 === count($this->seen) ? 0 : 2;
            }
        };

        $this->handleDirectly(new NewCommand($runner), ['my-app', '--directory', $this->root]);

        $this->assertCount(2, $runner->seen);
        $this->assertStringEndsWith('Running: composer validate' . PHP_EOL, $runner->seen[0]);
        $this->assertStringEndsWith('Running: composer install' . PHP_EOL, $runner->seen[1]);
        $this->assertStringEndsWith('Running: composer install' . PHP_EOL, $this->readStdout());
    }

    public function testEveryProjectFileIsWritten(): void
    {
        $status = $this->runCommand(['my-app', '--flavor', 'adr']);

        $this->assertSame(0, $status);

        foreach (
            [
                'composer.json',
                'crest.php',
                'crest',
                '.env',
                '.gitignore',
                '.htrouter.php',
                'README.md',
                'docker-compose.yml',
                'resources/docker/Dockerfile',
                'public/index.php',
                'src/AppFront.php',
                'src/Action/Get.php',
            ] as $path
        ) {
            $this->assertFileExists($this->root . '/my-app/' . $path);
        }
    }

    public function testForceOverwritesAPreviouslyGeneratedProject(): void
    {
        $this->runCommand(['my-app']);
        file_put_contents($this->root . '/my-app/composer.json', 'stale');

        $status = $this->runCommand(['my-app', '--force']);

        $this->assertSame(0, $status);
        $this->assertSame('project', $this->composer()['type']);
    }

    public function testForceReplacesTheBaseOfAnMvcProject(): void
    {
        // --force overwrites the files with the same names, also a base
        // without the marker. make:controller keeps such a base; new does not.
        $this->runCommand(['my-app', '--flavor', 'mvc']);
        file_put_contents(
            $this->root . '/my-app/src/Controllers/Base/CrestControllerBase.php',
            "<?php\n// mine\n"
        );

        $this->assertSame(0, $this->runCommand(['my-app', '--flavor', 'mvc', '--force']));
        $this->assertStringContainsString(
            'Generated by crest.',
            $this->read('src/Controllers/Base/CrestControllerBase.php')
        );
    }

    public function testForceRunsTheListOfTheNewCrestPhp(): void
    {
        // The second run overwrites crest.php. new must read the new file,
        // not the one that the first run has read.
        $this->runCommand(['my-app', '--flavor', 'adr']);
        $this->publishSteps([['composer', 'install']]);

        $runner = new FakeRunner();

        $this->runWith($runner, ['--force']);

        $this->assertSame([[['composer', 'install'], $this->root . '/my-app']], $runner->calls);
    }

    public function testForceWritesIntoANonEmptyDirectory(): void
    {
        mkdir($this->root . '/my-app');
        file_put_contents($this->root . '/my-app/notes.txt', 'mine');

        $status = $this->runCommand(['my-app', '--force']);

        $this->assertSame(0, $status);
        $this->assertSame('mine', $this->read('notes.txt'));
        $this->assertFileExists($this->root . '/my-app/composer.json');
    }

    public function testHelpDoesNotCallTheDirectoryAProjectRoot(): void
    {
        // `new` has no project yet. The option replaces the working directory,
        // and the project goes into it.
        $status = $this->runInWorkingDirectory(['--help']);

        $this->assertSame(0, $status);
        $this->assertMatchesRegularExpression(
            '/--directory=<value> +Directory to use instead of the working directory\R/',
            $this->readStdout()
        );
    }

    public function testNameArgumentIsRequired(): void
    {
        $status = $this->runCommand([]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString("missing required argument 'name'", $this->readStderr());
    }

    public function testNoFlavorOptionGivesAnMvcProject(): void
    {
        $this->assertSame(0, $this->runCommand(['my-app', '-n']));
        $this->assertStringContainsString("'flavor'    => 'mvc',", $this->read('crest.php'));
        $this->assertFileExists($this->root . '/my-app/src/Controllers/IndexController.php');
    }

    /**
     * @dataProvider variants
     */
    public function testNoPlaceholderIsLeftInAnMvcProject(string $variant): void
    {
        $this->runCommand(['my-app', '--flavor', 'mvc', '--phalcon', $variant]);

        $this->assertNoPlaceholderIn($this->root . '/my-app');
    }

    /**
     * @dataProvider variants
     */
    public function testNoPlaceholderIsLeftInAnyWrittenFile(string $variant): void
    {
        // ProjectStubsTest renders the stubs with its own values. This test
        // uses the values that NewCommand supplies, so a key that NewCommand
        // does not supply fails here.
        $this->runCommand(['my-app', '--phalcon', $variant]);

        $this->assertNoPlaceholderIn($this->root . '/my-app');
    }

    public function testNoViewsGivesAnMvcProjectWithNoViews(): void
    {
        $this->assertSame(0, $this->runCommand(['my-app', '--template-engine', 'NONE']));

        $front = $this->read('src/AppFront.php');

        $this->assertFileDoesNotExist($this->root . '/my-app/src/Providers/ViewProvider.php');
        $this->assertDirectoryDoesNotExist($this->root . '/my-app/themes');
        $this->assertStringContainsString("        'views'      => false,\n", $this->read('crest.php'));
        $this->assertStringContainsString(
            '(new Application($this->boot()))->useImplicitView(false)->handle($uri);',
            $front
        );
        $this->assertStringNotContainsString('ViewProvider', $front);
        $this->assertStringNotContainsString('themes/default', $this->read('README.md'));
        $this->assertStringContainsString(
            "return \$this->response->setJsonContent(['status' => 'ok']);",
            $this->read('src/Controllers/IndexController.php')
        );
    }

    public function testOneCommandIsCountedInTheSingular(): void
    {
        $this->publishSteps([['composer', 'install']]);

        $this->runWith(new FakeRunner());

        $this->assertStringEndsWith(
            "Ran 1 command from the 'new' key of crest.php" . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testSurroundingBackslashesAreDropped(): void
    {
        $this->runCommand(['my-app', '--namespace', '\\Acme\\']);

        $this->assertSame(['psr-4' => ['Acme\\' => 'src/']], $this->composer()['autoload']);
    }

    public function testTheClosingOutputOfACliProjectNamesItsService(): void
    {
        $this->runCommand(['my-app', '--flavor', 'cli', '--service', 'worker']);

        $this->assertStringContainsString(
            PHP_EOL . '    docker compose exec worker php cli.php main' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testTheClosingOutputOfACliProjectRunsTheMainTask(): void
    {
        $this->runCommand(['my-app', '--flavor', 'cli']);

        $target = $this->root . '/my-app';

        $this->assertSame(
            'Created ' . $target . '/' . PHP_EOL
            . PHP_EOL
            . 'Nothing runs it yet. With docker:' . PHP_EOL
            . PHP_EOL
            . '    cd ' . $target . PHP_EOL
            . '    ./crest up' . PHP_EOL
            . '    ./crest install' . PHP_EOL
            . '    docker compose exec app php cli.php main' . PHP_EOL
            . PHP_EOL
            . 'Or with PHP and composer on the host:' . PHP_EOL
            . PHP_EOL
            . '    cd ' . $target . PHP_EOL
            . '    composer install' . PHP_EOL
            . '    php cli.php main' . PHP_EOL
            . PHP_EOL
            . 'Then the task main runs from src/Tasks/MainTask.php' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testTheClosingOutputOfAMicroProjectNamesCrestServe(): void
    {
        // Micro serves HTTP, as MVC and ADR (#17).
        $this->runCommand(['my-app', '--flavor', 'micro']);

        $target = $this->root . '/my-app';

        $this->assertSame(
            'Created ' . $target . '/' . PHP_EOL
            . PHP_EOL
            . 'Nothing runs it yet. With docker:' . PHP_EOL
            . PHP_EOL
            . '    cd ' . $target . PHP_EOL
            . '    ./crest up' . PHP_EOL
            . '    ./crest install' . PHP_EOL
            . PHP_EOL
            . 'Or with PHP and composer on the host:' . PHP_EOL
            . PHP_EOL
            . '    cd ' . $target . PHP_EOL
            . '    composer install' . PHP_EOL
            . '    crest serve' . PHP_EOL
            . PHP_EOL
            . 'Then GET / answers from src/Handlers/IndexHandler.php' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testTheClosingOutputShowsBothWaysToRunIt(): void
    {
        $this->runCommand(['my-app', '--flavor', 'adr']);

        $target = $this->root . '/my-app';

        $this->assertSame(
            'Created ' . $target . '/' . PHP_EOL
            . PHP_EOL
            . 'Nothing runs it yet. With docker:' . PHP_EOL
            . PHP_EOL
            . '    cd ' . $target . PHP_EOL
            . '    ./crest up' . PHP_EOL
            . '    ./crest install' . PHP_EOL
            . PHP_EOL
            . 'Or with PHP and composer on the host:' . PHP_EOL
            . PHP_EOL
            . '    cd ' . $target . PHP_EOL
            . '    composer install' . PHP_EOL
            . '    crest serve' . PHP_EOL
            . PHP_EOL
            . 'Then GET / answers from src/Action/Get.php' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testTheDirectoryOptionNamesWhereTheProjectGoes(): void
    {
        // Not the working directory, and with a trailing slash: the project
        // must land in nested/, and the report must not show a double slash.
        $status = $this->runInWorkingDirectory(['my-app', '--directory', $this->root . '/nested/']);

        $this->assertSame(0, $status);
        $this->assertFileExists($this->root . '/nested/my-app/composer.json');
        $this->assertStringStartsWith(
            'Created ' . $this->root . '/nested/my-app/' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testTheDockerfileAcceptsIdsThatTheImageAlreadyUses(): void
    {
        // GID 20 is the main group on macOS, and the Debian image already has
        // it. Without -o, groupadd fails and the build stops.
        $this->runCommand(['my-app']);

        $dockerfile = $this->read('resources/docker/Dockerfile');

        $this->assertStringContainsString('groupadd -o -g "${GID}" "${GROUP}"', $dockerfile);
        $this->assertStringContainsString(
            'useradd -l -m -o -u "${UID}" -g "${GID}" -s /bin/bash "${USER}"',
            $dockerfile
        );
    }

    public function testTheDockerfileCommentsTheExtensionOutForV6(): void
    {
        $this->runCommand(['my-app', '--phalcon', 'v6']);

        $dockerfile = $this->read('resources/docker/Dockerfile');

        $this->assertStringContainsString("# Phalcon v6.\n", $dockerfile);
        $this->assertStringContainsString("\n# pie install --no-interaction phalcon/cphalcon:^5.24.1\n", $dockerfile);
        $this->assertStringNotContainsString("\npie install", $dockerfile);
    }

    public function testTheDockerfileInstallsTheExtensionForV5(): void
    {
        $this->runCommand(['my-app']);

        $dockerfile = $this->read('resources/docker/Dockerfile');

        $this->assertStringContainsString("# Phalcon v5.\n", $dockerfile);
        $this->assertStringContainsString("\npie install --no-interaction phalcon/cphalcon:^5.24.1\n", $dockerfile);
        $this->assertStringContainsString(
            'CMD ["php", "-S", "0.0.0.0:8080", "-t", "public", ".htrouter.php"]',
            $dockerfile
        );
    }

    public function testTheDockerfileInstallsTheExtensionVersionThatComposerRequires(): void
    {
        // NewCommand writes the constraint into composer.json and, through the
        // extensionConstraint placeholder, into the Dockerfile. They must
        // agree.
        $this->runCommand(['my-app']);

        preg_match(
            '#^pie install --no-interaction phalcon/cphalcon:(\S+)$#m',
            $this->read('resources/docker/Dockerfile'),
            $matches
        );

        $this->assertSame(
            ['php' => '>=8.4', 'ext-phalcon' => $matches[1] ?? ''],
            $this->composer()['require']
        );
    }

    public function testTheDockerFilesCarryTheProjectName(): void
    {
        $this->runCommand(['my-app']);

        $this->assertStringContainsString("PROJECT_PREFIX=my-app\n", $this->read('.env'));
        $this->assertStringContainsString(
            'container_name: ${PROJECT_PREFIX:-my-app}-app',
            $this->read('docker-compose.yml')
        );
        $this->assertStringStartsWith("# my-app\n", $this->read('README.md'));
    }

    public function testTheEndOfInputWritesNothing(): void
    {
        // Ctrl+D at the first question.
        $this->assertSame(1, $this->runCommand(['my-app'], true));
        $this->assertStringEndsWith('crest: no answer; input ended' . PHP_EOL, $this->readStderr());
        $this->assertDirectoryDoesNotExist($this->root . '/my-app');
    }

    public function testTheFirstFailureStopsTheList(): void
    {
        $this->publishSteps([['composer', 'validate'], ['composer', 'install'], ['crest', 'up']]);

        $runner = new FakeRunner(0, 2, 0);
        $status = $this->runWith($runner);

        $this->assertSame(2, $status);
        $this->assertCount(2, $runner->calls);
        $this->assertSame(
            "crest: 'composer install' failed with exit status 2; the files in "
            . $this->root . '/my-app/ stay' . PHP_EOL,
            $this->readStderr()
        );
        $this->assertStringNotContainsString('Ran ', $this->readStdout());
        $this->assertFileExists($this->root . '/my-app/composer.json');
    }

    public function testTheFlavorIsCaseInsensitive(): void
    {
        $this->runCommand(['my-app', '--flavor', 'MVC']);

        $this->assertStringContainsString("'flavor'    => 'mvc',", $this->read('crest.php'));
    }

    public function testTheFlavorIsTheFirstQuestion(): void
    {
        // Flavor, template engine, namespace, PHP version, Phalcon version,
        // runtime, service, database. MVC has three engines: phtml, volt
        // (#85), and none for no views (#83).
        $this->answers("mvc\n\n\n\n\n\n\n\n");

        $this->assertSame(0, $this->runCommand(['my-app'], true));
        $this->assertStringStartsWith(
            'Flavor (mvc, adr, cli, micro) [mvc]: Template engine (phtml, volt, none) [phtml]: Root namespace [App]: ',
            $this->readStderr()
        );
        $this->assertStringContainsString("'flavor'    => 'mvc',", $this->read('crest.php'));
    }

    public function testTheFrontControllerIsRendered(): void
    {
        // Asserted whole: this is generated code nobody reviews.
        $this->runCommand(['my-app', '--flavor', 'adr']);

        $this->assertSame(
            "<?php\n"
            . "\n"
            . "declare(strict_types=1);\n"
            . "\n"
            . "namespace App;\n"
            . "\n"
            . "use Phalcon\\ADR\\Application;\n"
            . "use Phalcon\\ADR\\Front\\AbstractHttpFront;\n"
            . "use Phalcon\\Container\\Container;\n"
            . "use Phalcon\\Contracts\\ADR\\Application as ApplicationInterface;\n"
            . "\n"
            . "/**\n"
            . " * The front controller. public/index.php runs it for every request, and\n"
            . " * crest boots it for container:list and event:list.\n"
            . " *\n"
            . " * Add services by overriding registerProviders(); `crest make:provider`\n"
            . " * prints the override to paste here.\n"
            . " */\n"
            . "final class AppFront extends AbstractHttpFront\n"
            . "{\n"
            . "    protected function getApplication(Container \$container): ApplicationInterface\n"
            . "    {\n"
            . "        return (new Application(\$container))\n"
            . "            ->setBaseNamespace('App\\Action')\n"
            . "            ->setActionDirectory(\$this->projectRoot . '/src/Action');\n"
            . "    }\n"
            . "}\n",
            $this->read('src/AppFront.php')
        );
    }

    public function testTheGeneratedConfigStatesEveryKey(): void
    {
        $this->runCommand(['my-app', '--flavor', 'adr']);

        // The docblock comes before declare(): PSR-12 puts the file docblock
        // first in the header.
        $this->assertSame(
            "<?php\n"
            . "\n"
            . "/**\n"
            . " * Crest configuration. Run `crest config:show` to see every value and where\n"
            . " * it came from.\n"
            . " */\n"
            . "\n"
            . "declare(strict_types=1);\n"
            . "\n"
            . "return [\n"
            . "    'flavor'    => 'adr',\n"
            . "    'namespace' => 'App',\n"
            . "    'bootstrap' => App\\AppFront::class,\n"
            . "    'paths'     => [\n"
            . "        'action'     => 'src/Action',\n"
            . "        'command'    => 'src/Command',\n"
            . "        'middleware' => 'src/Middleware',\n"
            . "        'provider'   => 'src/Provider',\n"
            . "        'repository' => 'src/Repository',\n"
            . "        'responder'  => 'src/Responder',\n"
            . "    ],\n"
            . "    'runtime'   => ['type' => 'docker', 'service' => 'app'],\n"
            . "];\n",
            $this->read('crest.php')
        );
    }

    public function testTheGitignoreKeepsVendorOut(): void
    {
        $this->runCommand(['my-app']);

        $this->assertSame("/vendor/\n", $this->read('.gitignore'));
    }

    public function testTheHelpGivesThePhalconConstraints(): void
    {
        $status = $this->runInWorkingDirectory(['--help']);

        $this->assertSame(0, $status);
        $this->assertMatchesRegularExpression(
            '/--phalcon=<value> +Phalcon: v5 \(ext-phalcon \^5\.24\.1\) or v6 \(phalcon\/phalcon \^6\.0\)'
            . '\. Default: v5\R/',
            $this->readStdout()
        );
    }

    public function testTheHelpListsTheFlavors(): void
    {
        $status = $this->runInWorkingDirectory(['--help']);

        $this->assertSame(0, $status);
        $this->assertMatchesRegularExpression(
            '/--flavor=<value> +Flavor: mvc, adr, cli or micro\. Default: mvc\R/',
            $this->readStdout()
        );
    }

    public function testTheLauncherIsExecutable(): void
    {
        if ('Windows' === PHP_OS_FAMILY) {
            $this->markTestSkipped('Windows has no executable mode');
        }

        $this->runCommand(['my-app']);

        $this->assertSame(0o755, fileperms($this->root . '/my-app/crest') & 0o777);
    }

    public function testTheMvcConfigStatesEveryKey(): void
    {
        $this->runCommand(['my-app', '--flavor', 'mvc']);

        $this->assertSame(
            "<?php\n"
            . "\n"
            . "/**\n"
            . " * Crest configuration. Run `crest config:show` to see every value and where\n"
            . " * it came from.\n"
            . " */\n"
            . "\n"
            . "declare(strict_types=1);\n"
            . "\n"
            . "return [\n"
            . "    'flavor'    => 'mvc',\n"
            . "    'namespace' => 'App',\n"
            . "    'bootstrap' => App\\AppFront::class,\n"
            . "    'models'    => [\n"
            . "        // Property names in camelCase. A change renames the properties of\n"
            . "        // each model, so choose before the first make:model.\n"
            . "        'camelCase' => false,\n"
            . "        // Protected properties with a getter and a setter for each, as\n"
            . "        // devtools --get-set. A change changes the base of each model.\n"
            . "        'getSet'    => false,\n"
            . "        // The class name of a table, when the default name does not fit,\n"
            . "        // e.g. 'user_logins' => 'Login'.\n"
            . "        'classes'   => [],\n"
            . "    ],\n"
            . "    'paths'     => [\n"
            . "        'command'    => 'src/Command',\n"
            . "        'controller' => 'src/Controllers',\n"
            . "        'form'       => 'src/Forms',\n"
            . "        'model'      => 'src/Models',\n"
            . "        'module'     => 'src/Modules',\n"
            . "        'provider'   => 'src/Providers',\n"
            . "        'views'      => 'themes/default',\n"
            . "    ],\n"
            . "    'runtime'   => ['type' => 'docker', 'service' => 'app'],\n"
            . "];\n",
            $this->read('crest.php')
        );
    }

    public function testTheMvcFrontControllerIsRendered(): void
    {
        // Asserted whole: this is generated code nobody reviews.
        $this->runCommand(['my-app', '--flavor', 'mvc']);

        $this->assertSame(
            "<?php\n"
            . "\n"
            . "declare(strict_types=1);\n"
            . "\n"
            . "namespace App;\n"
            . "\n"
            . "use App\\Providers\\DispatcherProvider;\n"
            . "use App\\Providers\\UrlProvider;\n"
            . "use App\\Providers\\ViewProvider;\n"
            . "use Phalcon\\Di\\DiInterface;\n"
            . "use Phalcon\\Di\\FactoryDefault;\n"
            . "use Phalcon\\Di\\ServiceProviderInterface;\n"
            . "use Phalcon\\Http\\ResponseInterface;\n"
            . "use Phalcon\\Mvc\\Application;\n"
            . "\n"
            . "/**\n"
            . " * The front controller. public/index.php runs it for every request,\n"
            . " * and crest.php names it, so that crest can boot it.\n"
            . " *\n"
            . " * Add a service with a provider in providers(). `crest make:provider` writes\n"
            . " * the provider, and prints the line to add here.\n"
            . " */\n"
            . "final class AppFront\n"
            . "{\n"
            . "    public function __construct(private readonly string \$projectRoot)\n"
            . "    {\n"
            . "    }\n"
            . "\n"
            . "    /**\n"
            . "     * The container with the services of the application.\n"
            . "     */\n"
            . "    public function boot(): DiInterface\n"
            . "    {\n"
            . "        \$container = new FactoryDefault();\n"
            . "\n"
            . "        foreach (\$this->providers() as \$provider) {\n"
            . "            \$container->register(\$provider);\n"
            . "        }\n"
            . "\n"
            . "        return \$container;\n"
            . "    }\n"
            . "\n"
            . "    /**\n"
            . "     * Handles the request, and sends the response. The return value is the\n"
            . "     * exit status of public/index.php.\n"
            . "     */\n"
            . "    public function run(): int\n"
            . "    {\n"
            . "        \$uri      = (string) (\$_SERVER['REQUEST_URI'] ?? '/');\n"
            . "        \$response = (new Application(\$this->boot()))->handle(\$uri);\n"
            . "\n"
            . "        if (\$response instanceof ResponseInterface) {\n"
            . "            \$response->send();\n"
            . "        }\n"
            . "\n"
            . "        return 0;\n"
            . "    }\n"
            . "\n"
            . "    /**\n"
            . "     * @return list<ServiceProviderInterface>\n"
            . "     */\n"
            . "    private function providers(): array\n"
            . "    {\n"
            . "        return [\n"
            . "            new DispatcherProvider(),\n"
            . "            new UrlProvider(),\n"
            . "            new ViewProvider(\$this->projectRoot . '/themes/default'),\n"
            . "        ];\n"
            . "    }\n"
            . "}\n",
            $this->read('src/AppFront.php')
        );
    }

    public function testTheMvcReportNamesTheIndexController(): void
    {
        $this->runCommand(['my-app', '--flavor', 'mvc']);

        $this->assertStringEndsWith(
            PHP_EOL . 'Then GET / answers from src/Controllers/IndexController.php' . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testTheMvcSeedComesFromTheControllerStubs(): void
    {
        // The packaged controller stubs, as make:controller renders them.
        $this->runCommand(['my-app', '--flavor', 'mvc', '--namespace', 'Shop']);

        $stub = new Stub(Paths::stubs(), 'mvc');

        $this->assertSame(
            $stub->render(
                'controller-base',
                ['class' => 'CrestControllerBase', 'namespace' => 'Shop\\Controllers\\Base']
            ),
            $this->read('src/Controllers/Base/CrestControllerBase.php')
        );
        $this->assertSame(
            $stub->render(
                'controller',
                [
                    'base'          => 'CrestControllerBase',
                    'baseNamespace' => 'Shop\\Controllers\\Base',
                    'class'         => 'IndexController',
                    'namespace'     => 'Shop\\Controllers',
                ]
            ),
            $this->read('src/Controllers/IndexController.php')
        );
    }

    public function testTheMvcViewsCarryTheProjectName(): void
    {
        $this->runCommand(['my-app', '--flavor', 'mvc']);

        $this->assertStringContainsString('<title>my-app</title>', $this->read('themes/default/index.phtml'));
        $this->assertStringContainsString('<h1>my-app</h1>', $this->read('themes/default/index/index.phtml'));
    }

    public function testTheNewKeyRunsEachCommandInTheProject(): void
    {
        $this->publishSteps([['composer', 'install'], ['composer', 'test']]);

        $runner = new FakeRunner();
        $status = $this->runWith($runner);
        $target = $this->root . '/my-app';

        $this->assertSame(0, $status);
        $this->assertSame(
            [
                [['composer', 'install'], $target],
                [['composer', 'test'], $target],
            ],
            $runner->calls
        );
        $this->assertSame([[], []], $runner->environments);
        $this->assertSame(
            'Created ' . $target . '/' . PHP_EOL
            . PHP_EOL
            . 'Running: composer install' . PHP_EOL
            . 'Running: composer test' . PHP_EOL
            . "Ran 2 commands from the 'new' key of crest.php" . PHP_EOL,
            $this->readStdout()
        );
    }

    public function testThePhalconVersionIsCaseInsensitive(): void
    {
        $this->runCommand(['my-app', '--phalcon', 'V6']);

        $this->assertSame(
            ['php' => '>=8.4', 'phalcon/phalcon' => '^6.0'],
            $this->composer()['require']
        );
    }

    public function testThePhpFloorItselfIsAccepted(): void
    {
        $status = $this->runCommand(['my-app', '--php', '8.2']);

        $this->assertSame(0, $status);
    }

    public function testThePhpVersionReachesComposerAndTheDockerfile(): void
    {
        $this->runCommand(['my-app', '--php', '8.3']);

        $this->assertSame(['php' => '>=8.3', 'ext-phalcon' => '^5.24.1'], $this->composer()['require']);
        $this->assertStringContainsString(
            "ARG PHP_VERSION=8.3\n",
            $this->read('resources/docker/Dockerfile')
        );
    }

    public function testTheQuestionsFillTheValuesThatNoOptionGives(): void
    {
        // Flavor, namespace, PHP version, Phalcon version, runtime, database.
        $this->answers("adr\nShop\n8.3\nv6\nhost\n\n");

        $this->assertSame(0, $this->runCommand(['my-app'], true));
        $this->assertStringContainsString(
            'Flavor (mvc, adr, cli, micro) [mvc]: Root namespace [App]: PHP version [8.4]: '
            . 'Phalcon version (v5, v6) [v5]: Runtime (host, docker) [docker]: ',
            $this->readStderr()
        );
        $this->assertSame(['php' => '>=8.3', 'phalcon/phalcon' => '^6.0'], $this->composer()['require']);
        $this->assertStringContainsString("'namespace' => 'Shop',", $this->read('crest.php'));
        $this->assertStringContainsString("'runtime'   => ['type' => 'host'],", $this->read('crest.php'));
    }

    public function testTheRouterScriptIsRendered(): void
    {
        $this->runCommand(['my-app']);

        $this->assertSame(
            "<?php\n"
            . "\n"
            . "/**\n"
            . " * Router for PHP's built-in server. crest serve and the container\n"
            . " * (resources/docker/Dockerfile) use it.\n"
            . " * A request for a real file under public/ gets that file. All other requests\n"
            . " * go to the front controller.\n"
            . " */\n"
            . "\n"
            . "declare(strict_types=1);\n"
            . "\n"
            . "\$uri = urldecode((string) parse_url((string) \$_SERVER['REQUEST_URI'], PHP_URL_PATH));\n"
            . "\n"
            . "if ('/' !== \$uri && true === file_exists(__DIR__ . '/public' . \$uri)) {\n"
            . "    return false;\n"
            . "}\n"
            . "\n"
            . "require_once __DIR__ . '/public/index.php';\n",
            $this->read('.htrouter.php')
        );
    }

    public function testTheRuntimeIsCaseInsensitive(): void
    {
        $this->runCommand(['my-app', '--runtime', 'HOST']);

        $this->assertStringContainsString("'runtime'   => ['type' => 'host'],", $this->read('crest.php'));
    }

    public function testTheRuntimeOptionsSkipTheirQuestions(): void
    {
        // Each value has an option, so a run in a terminal asks nothing.
        $status = $this->runCommand(
            [
                'my-app',
                '--flavor',
                'adr',
                '--namespace',
                'Acme',
                '--php',
                '8.2',
                '--phalcon',
                'v6',
                '--runtime',
                'docker',
                '--service',
                'web',
                '--database',
                'none',
            ],
            true
        );

        $this->assertSame(0, $status);
        $this->assertSame('', $this->readStderr());
        $this->assertStringContainsString(
            "'runtime'   => ['type' => 'docker', 'service' => 'web'],",
            $this->read('crest.php')
        );
        $this->assertStringContainsString("\n  web:\n", $this->read('docker-compose.yml'));
    }

    public function testTheSeedActionIsTheRootAction(): void
    {
        // The packaged action stub, as make:action would render GET /.
        $this->runCommand(['my-app', '--flavor', 'adr']);

        $expected = (new Stub(Paths::stubs(), 'adr'))->render(
            'action',
            [
                'attributes' => '',
                'class'      => 'Get',
                'namespace'  => 'App\\Action',
                'params'     => '',
            ]
        );

        $this->assertSame($expected, $this->read('src/Action/Get.php'));
        $this->assertStringContainsString('final class Get implements Action', $expected);
    }

    public function testTheWebEntryPointIsRendered(): void
    {
        $this->runCommand(['my-app']);

        $this->assertSame(
            "<?php\n"
            . "\n"
            . "declare(strict_types=1);\n"
            . "\n"
            . "use App\\AppFront;\n"
            . "\n"
            . "\$root = dirname(__DIR__);\n"
            . "\n"
            . "require_once \$root . '/vendor/autoload.php';\n"
            . "\n"
            . "exit((new AppFront(\$root))->run());\n",
            $this->read('public/index.php')
        );
    }

    public function testTheWordCrestRunsThisCrest(): void
    {
        // The crest that runs new, with the same PHP: the user can have no
        // crest on the PATH.
        $this->publishSteps([['crest', 'up', '--build']]);

        $runner = new FakeRunner();

        $this->runWith($runner);

        $this->assertSame(
            [[[PHP_BINARY, Paths::root() . '/bin/crest', 'up', '--build'], $this->root . '/my-app']],
            $runner->calls
        );
        $this->assertStringContainsString('Running: crest up --build' . PHP_EOL, $this->readStdout());
    }

    public function testVoltGivesAnMvcProjectWithVoltViews(): void
    {
        $this->assertSame(0, $this->runCommand(['my-app', '--template-engine', 'volt', '--phalcon', 'v6']));

        $layout = $this->read('themes/default/index.volt');

        $this->assertStringContainsString("    'templateEngine' => 'volt',\n", $this->read('crest.php'));
        $this->assertStringContainsString(
            "use Phalcon\\Mvc\\View\\Engine\\Volt;\n",
            $this->read('src/Providers/ViewProvider.php')
        );
        $this->assertStringContainsString(
            "new ViewProvider(\$this->projectRoot . '/themes/default', \$this->projectRoot . '/var/cache/volt'),",
            $this->read('src/AppFront.php')
        );
        $this->assertStringContainsString("    <title>my-app</title>\n", $layout);
        $this->assertStringContainsString("{{ content() }}\n", $layout);
        $this->assertStringContainsString('<h1>my-app</h1>', $this->read('themes/default/index/index.volt'));
        $this->assertSame("*\n!.gitignore\n", $this->read('var/cache/volt/.gitignore'));
        // phalcon/phalcon brings phalcon/volt.
        $this->assertSame(['php' => '>=8.4', 'phalcon/phalcon' => '^6.0'], $this->composer()['require']);
    }

    public function testWithoutANewKeyNothingRuns(): void
    {
        // The packaged stub has no key: the D01 behavior.
        $runner = new FakeRunner();
        $status = $this->runWith($runner);

        $this->assertSame(0, $status);
        $this->assertSame([], $runner->calls);
        $this->assertStringContainsString('Nothing runs it yet. With docker:', $this->readStdout());
    }

    public function testWithoutDirectoryTheProjectLandsInTheWorkingDirectory(): void
    {
        // startScratchProject() moved the working directory into the scratch
        // root, as a user would cd into the directory they want.
        $status = $this->runInWorkingDirectory(['my-app']);

        $this->assertSame(0, $status);
        $this->assertFileExists($this->root . '/my-app/composer.json');
        $this->assertStringStartsWith('Created my-app/' . PHP_EOL, $this->readStdout());
        $this->assertStringContainsString('    cd my-app' . PHP_EOL, $this->readStdout());
    }

    private function assertNoPlaceholderIn(string $directory): void
    {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
        );

        $scanned = 0;

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            $scanned++;

            $this->assertStringNotContainsString(
                '{{',
                (string) file_get_contents($file->getPathname()),
                sprintf('%s still has a placeholder', $file->getPathname())
            );
        }

        $this->assertGreaterThan(0, $scanned);
    }

    /**
     * @return array<string, mixed>
     */
    private function composer(): array
    {
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($this->read('composer.json'), true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }

    /**
     * Publishes the packaged project-config stub into a folder of the
     * overrides, with one text replaced. Gives the path of the copy.
     */
    private function publishConfig(string $folder, string $search, string $replace): string
    {
        $override = StubPaths::overridePath($this->root, $folder . '/project-config');

        mkdir(dirname($override), 0o775, true);
        file_put_contents(
            $override,
            str_replace(
                $search,
                $replace,
                (string) file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'shared/project-config'))
            )
        );

        return $override;
    }

    /**
     * Publishes the text of 2.0 of a shared stub with a part (#187): the
     * packaged main stub with the web part in place of its placeholder, where
     * stub:publish puts it. Gives the path of the copy.
     */
    private function publishOldCopy(string $name, string $placeholder, string $part): string
    {
        $copy = StubPaths::overridePath($this->root, 'shared/' . $name);

        mkdir(dirname($copy), 0o775, true);
        file_put_contents(
            $copy,
            str_replace(
                '{{ ' . $placeholder . ' }}',
                (string) file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'shared/' . $part)),
                (string) file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'shared/' . $name))
            )
        );

        return $copy;
    }

    /**
     * Publishes the text of 2.0 of the MVC dispatcher (#187) into a folder of
     * the overrides: the packaged shared stub with the MVC text in place of
     * its placeholders, and a mark in the comment of the class. Gives the
     * path of the copy.
     */
    private function publishOldDispatcher(string $folder): string
    {
        $copy = StubPaths::overridePath($this->root, $folder . '/project-provider-dispatcher');

        mkdir(dirname($copy), 0o775, true);
        file_put_contents(
            $copy,
            str_replace(
                [
                    '{{ dispatcherUseFirst }}',
                    '{{ dispatcherUseLast }}',
                    '{{ handlers }}',
                    '{{ handlerNamespace }}',
                    ' * The dispatcher.',
                ],
                [
                    '',
                    "use Phalcon\\Mvc\\Dispatcher;\n",
                    'controllers',
                    '{{ controllerNamespace }}',
                    ' * The copy of 2.0.',
                ],
                (string) file_get_contents(
                    StubPaths::packagedPath(Paths::stubs(), 'shared/project-provider-dispatcher')
                )
            )
        );

        return $copy;
    }

    /**
     * Publishes the packaged project-config stub with a `new` key, where new
     * reads its overrides: the mvc folder by default, or the shared folder,
     * where stub:publish puts it.
     */
    private function publishSteps(mixed $steps, string $folder = 'mvc'): void
    {
        $override = StubPaths::overridePath($this->root, $folder . '/project-config');

        mkdir(dirname($override), 0o775, true);
        file_put_contents(
            $override,
            str_replace(
                "\n];\n",
                "\n    'new'       => " . var_export($steps, true) . ",\n];\n",
                (string) file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'shared/project-config'))
            )
        );
    }

    /**
     * Publishes a packaged stub without one placeholder, as a copy from before
     * the placeholder, where new reads the copies. Gives the path of the copy.
     */
    private function publishWithout(string $folder, string $name, string $placeholder): string
    {
        $copy = StubPaths::overridePath($this->root, $folder . '/' . $name);

        mkdir(dirname($copy), 0o775, true);
        file_put_contents(
            $copy,
            str_replace(
                '{{ ' . $placeholder . ' }}',
                '',
                (string) file_get_contents(StubPaths::packagedPath(Paths::stubs(), $folder . '/' . $name))
            )
        );

        return $copy;
    }

    private function read(string $path): string
    {
        return (string) file_get_contents($this->root . '/my-app/' . $path);
    }

    /**
     * @param list<string> $arguments
     */
    private function runCommand(array $arguments, bool $interactive = false): int
    {
        return $this->runProjectCommand('new', NewCommand::class, $arguments, $interactive);
    }

    /**
     * Runs `new` with no --directory added, the way a user types it.
     *
     * @param list<string> $arguments
     */
    private function runInWorkingDirectory(array $arguments): int
    {
        return $this->runThroughKernel('new', NewCommand::class, $arguments);
    }

    /**
     * Runs `new my-app` without the kernel, with a fake runner.
     *
     * @param list<string> $options
     */
    private function runWith(FakeRunner $runner, array $options = []): int
    {
        return $this->handleDirectly(
            new NewCommand($runner),
            ['my-app', '--directory', $this->root, ...$options]
        );
    }

    /**
     * The files of the project, with '/' on each OS, sorted.
     *
     * @return list<string>
     */
    private function writtenFiles(): array
    {
        $prefix = $this->root . '/my-app/';
        $files  = [];

        /** @var SplFileInfo $file */
        foreach (
            new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($prefix, FilesystemIterator::SKIP_DOTS)
            ) as $file
        ) {
            $files[] = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($prefix)));
        }

        sort($files);

        return $files;
    }
}
