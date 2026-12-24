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

namespace Crest\Tests\Unit\Generator;

use Crest\Catalog\Catalog;
use Crest\Catalog\StubPaths;
use Crest\Console\PackageVersion;
use Crest\Paths;
use Crest\Stub\Stub;
use ParseError;
use Phalcon\Mvc\View\Engine\Volt\Compiler;
use PHPUnit\Framework\TestCase;

use function array_keys;
use function basename;
use function class_exists;
use function extension_loaded;
use function file_get_contents;
use function in_array;
use function interface_exists;
use function json_decode;
use function preg_match_all;
use function sprintf;
use function str_contains;
use function str_replace;
use function str_starts_with;
use function substr_count;
use function token_get_all;

use const JSON_THROW_ON_ERROR;
use const TOKEN_PARSE;

/**
 * The project-* stubs render a whole application for `crest new`, not one
 * artifact class. StubContractsTest skips them, and this test holds their
 * contract: the stubs of each flavor that `new` creates, and the shared ones.
 */
final class ProjectStubsTest extends TestCase
{
    /**
     * The provider and database stubs that ADR keeps in its own folder: they
     * register the providers of an ADR project.
     */
    private const ADR_STUBS = [
        'fragment-guidance-database',
        'fragment-guidance-database-no-front',
        'fragment-guidance-provider',
        'project-provider-db',
        'project-provider-db-sqlite',
        'provider',
    ];

    /**
     * The flavors that `new` creates. Each one also finds the shared project
     * stubs.
     */
    private const FLAVORS = ['adr', 'cli', 'mvc'];

    /**
     * Every placeholder that the project stubs use, as one superset.
     * NewCommand and the skeletons supply exactly these keys.
     */
    private const REPLACEMENTS = [
        'actionNamespace'     => 'App\\Action',
        'actionPath'          => 'src/Action',
        'adapter'             => 'Mysql',
        'autoloader'          => 'vendor/autoload.php',
        'base'                => 'CrestControllerBase',
        'baseFolder'          => 'Base',
        'baseNamespace'       => 'App\\Controllers\\Base',
        'bootstrap'           => "    'bootstrap' => App\\AppFront::class,\n",
        'charset'             => "            'charset'  => 'utf8mb4',\n",
        'class'               => 'IndexController',
        'cliScript'           => 'cli.php',
        'controllerNamespace' => 'App\\Controllers',
        'controllerPath'      => 'src/Controllers',
        'crestConstraint'     => '^1.0',
        'databaseEnv'         => '',
        'databaseFile'        => 'storage/database.sqlite',
        'databaseIgnore'      => '',
        'databaseInstall'     => '',
        'databaseName'        => 'my_app',
        'databasePort'        => '3306',
        'databaseService'     => '',
        'databaseUser'        => 'my_app',
        'dbProvider'          => '',
        'dbUse'               => '',
        'dependsOn'           => '',
        'documentRoot'        => 'public',
        'dsnCharset'          => ';charset=utf8mb4',
        'dsnDriver'           => 'mysql',
        'extensionConstraint' => '^5.18',
        'flavor'              => 'adr',
        'front'               => 'AppFront',
        'implicitView'        => '',
        'jsonNamespace'       => 'App',
        'models'              => '',
        'namespace'           => 'App',
        'paths'               => "        'action' => 'src/Action',\n",
        'phalconConstraint'   => '^5',
        'phalconPackage'      => 'ext-phalcon',
        'phalconVariant'      => 'v5',
        'phpVersion'          => '8.4',
        'port'                => '8080',
        'portVariable'        => 'APP_PORT',
        'project'             => 'my-app',
        'providerNamespace'   => 'App\\Providers',
        'providerPath'        => 'src/Providers',
        'registerProviders'   => '',
        'router'              => '.htrouter.php',
        'runtime'             => "['type' => 'docker', 'service' => 'app']",
        'seed'                => 'Get',
        'service'             => 'app',
        'source'              => 'src',
        'taskNamespace'       => 'App\\Tasks',
        'taskPath'            => 'src/Tasks',
        'templateEngine'      => '',
        'v5'                  => '',
        'viewProvider'        => "            new ViewProvider(\$this->projectRoot . '/themes/default'),\n",
        'viewUse'             => "use App\\Providers\\ViewProvider;\n",
        'viewsPath'           => 'themes/default',
        'viewsRow'            => "| `themes/default/` | The views |\n",
        'voltCache'           => 'var/cache/volt',
    ];

    /**
     * The model, provider and database stubs in the shared folder: each
     * flavor with models, providers or a database can use them.
     */
    private const SHARED_STUBS = [
        'fragment-guidance-database',
        'fragment-guidance-database-no-front',
        'fragment-guidance-provider',
        'fragment-model-belongs-to',
        'fragment-model-column-map',
        'fragment-model-get-set',
        'fragment-model-has-many',
        'fragment-model-property',
        'fragment-model-schema',
        'model',
        'model-base',
        'provider',
    ];

    /**
     * The project stubs of the Volt views. They have `[[ name ]]` (#85).
     */
    private const VOLT_VIEWS = ['project-volt-index', 'project-volt-layout'];

    /**
     * The provider and database stubs that ADR keeps in its own folder.
     *
     * @return iterable<string, array{string}>
     */
    public static function adrStubs(): iterable
    {
        foreach (self::ADR_STUBS as $name) {
            yield $name => [$name];
        }
    }

    /**
     * The CLI copies of the shared docker stubs (#12): the text of the shared
     * stub that the copy does not have, and the text in its place. A CLI
     * project has no web server, so it has no port.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function cliCopies(): iterable
    {
        yield 'project-compose' => [
            'project-compose',
            "    ports:\n" . '      - "${{{ portVariable }}:-{{ port }}}:8080"' . "\n",
            '',
        ];
        yield 'project-dockerfile' => [
            'project-dockerfile',
            "# mounts the project at /srv, and `crest install` runs composer there.\n"
            . "EXPOSE 8080\n"
            . "\n"
            . 'CMD ["php", "-S", "0.0.0.0:8080", "-t", "{{ documentRoot }}", "{{ router }}"]' . "\n",
            "# mounts the project at /srv, and `crest install` runs composer there. The\n"
            . "# container stays up, so that `docker compose exec` can run a task.\n"
            . 'CMD ["sleep", "infinity"]' . "\n",
        ];
        yield 'project-env' => ['project-env', "{{ portVariable }}={{ port }}\n", ''];
    }

    /**
     * The project stubs that import classes.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function importingStubs(): iterable
    {
        yield 'adr/project-front' => ['adr', 'project-front'];
        yield 'adr/project-provider-db' => ['adr', 'project-provider-db'];
        yield 'adr/project-provider-db-sqlite' => ['adr', 'project-provider-db-sqlite'];
        yield 'cli/project-front' => ['cli', 'project-front'];
        yield 'cli/project-provider-db' => ['cli', 'project-provider-db'];
        yield 'cli/project-provider-db-sqlite' => ['cli', 'project-provider-db-sqlite'];
        yield 'cli/project-provider-dispatcher' => ['cli', 'project-provider-dispatcher'];
        yield 'mvc/project-front' => ['mvc', 'project-front'];
        yield 'mvc/project-none-controller' => ['mvc', 'project-none-controller'];
        yield 'mvc/project-phtml-provider' => ['mvc', 'project-phtml-provider'];
        yield 'mvc/project-provider-db' => ['mvc', 'project-provider-db'];
        yield 'mvc/project-provider-db-sqlite' => ['mvc', 'project-provider-db-sqlite'];
        yield 'mvc/project-provider-dispatcher' => ['mvc', 'project-provider-dispatcher'];
        yield 'mvc/project-provider-url' => ['mvc', 'project-provider-url'];
        yield 'mvc/project-volt-provider' => ['mvc', 'project-volt-provider'];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function phpStubs(): iterable
    {
        yield 'adr/project-front' => ['adr', 'project-front'];
        yield 'adr/project-provider-db' => ['adr', 'project-provider-db'];
        yield 'adr/project-provider-db-sqlite' => ['adr', 'project-provider-db-sqlite'];
        yield 'cli/project-cli' => ['cli', 'project-cli'];
        yield 'cli/project-front' => ['cli', 'project-front'];
        yield 'cli/project-provider-db' => ['cli', 'project-provider-db'];
        yield 'cli/project-provider-db-sqlite' => ['cli', 'project-provider-db-sqlite'];
        yield 'cli/project-provider-dispatcher' => ['cli', 'project-provider-dispatcher'];
        yield 'mvc/project-front' => ['mvc', 'project-front'];
        yield 'mvc/project-none-controller' => ['mvc', 'project-none-controller'];
        yield 'mvc/project-phtml-index' => ['mvc', 'project-phtml-index'];
        yield 'mvc/project-phtml-layout' => ['mvc', 'project-phtml-layout'];
        yield 'mvc/project-phtml-provider' => ['mvc', 'project-phtml-provider'];
        yield 'mvc/project-provider-db' => ['mvc', 'project-provider-db'];
        yield 'mvc/project-provider-db-sqlite' => ['mvc', 'project-provider-db-sqlite'];
        yield 'mvc/project-provider-dispatcher' => ['mvc', 'project-provider-dispatcher'];
        yield 'mvc/project-provider-url' => ['mvc', 'project-provider-url'];
        yield 'mvc/project-volt-provider' => ['mvc', 'project-volt-provider'];
        yield 'shared/project-config' => ['adr', 'project-config'];
        yield 'shared/project-htrouter' => ['adr', 'project-htrouter'];
        yield 'shared/project-index' => ['adr', 'project-index'];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function projectStubs(): iterable
    {
        yield from self::packagedNames();
    }

    /**
     * The model, provider and database stubs in the shared folder.
     *
     * @return iterable<string, array{string}>
     */
    public static function sharedStubs(): iterable
    {
        foreach (self::SHARED_STUBS as $name) {
            yield $name => [$name];
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function voltViews(): iterable
    {
        foreach (self::VOLT_VIEWS as $name) {
            yield $name => [$name];
        }
    }

    /**
     * The placeholders of a stub: `[[ name ]]` for a Volt view (#85).
     *
     * @return array{string, string}
     */
    private static function delimiters(string $name): array
    {
        return true === in_array($name, self::VOLT_VIEWS, true) ? ['[[ ', ' ]]'] : ['{{ ', ' }}'];
    }

    /**
     * Every packaged project stub that `new` renders: the project stubs of the
     * list of each flavor. The key is the entry (`<folder>/<name>`), so a
     * shared stub is in the result one time.
     *
     * @return array<string, array{string, string}> The flavor and the name
     */
    private static function packagedNames(): array
    {
        $stubs = [];

        foreach (self::FLAVORS as $flavor) {
            foreach ((new Catalog(Paths::stubs()))->list($flavor)->entries() as $entry) {
                if (true === str_starts_with(basename($entry), Stub::PROJECT_PREFIX)) {
                    $stubs[$entry] ??= [$flavor, basename($entry)];
                }
            }
        }

        return $stubs;
    }

    /**
     * @dataProvider adrStubs
     */
    public function testAdrKeepsItsOwnProviderAndDatabaseStubs(string $name): void
    {
        $this->assertSame('adr/' . $name, (new Catalog(Paths::stubs()))->list('adr')->entry($name));
    }

    /**
     * A Volt view of `new` compiles to PHP that parses (#85).
     *
     * @dataProvider voltViews
     */
    public function testAVoltViewCompiles(string $name): void
    {
        $this->assertNotEmpty(token_get_all((new Compiler())->compileString($this->render('mvc', $name)), TOKEN_PARSE));
    }

    /**
     * An import in the root namespace names a class of the generated
     * project, which does not exist here. GeneratedMvcProjectTest loads
     * those.
     *
     * @dataProvider importingStubs
     */
    public function testEveryImportResolves(string $flavor, string $name): void
    {
        if (
            false === PackageVersion::isInstalled('phalcon/phalcon')
            && false === extension_loaded('phalcon')
        ) {
            $this->markTestSkipped('resolving the imports needs Phalcon present');
        }

        preg_match_all('/^use\s+([\w\\\\]+)/m', $this->render($flavor, $name), $matches);

        $this->assertNotEmpty($matches[1]);

        foreach ($matches[1] as $import) {
            if (true === str_starts_with($import, self::REPLACEMENTS['namespace'] . '\\')) {
                continue;
            }

            $this->assertTrue(
                class_exists($import) || interface_exists($import),
                sprintf('%s imports %s, which does not exist', $name, $import)
            );
        }
    }

    /**
     * @dataProvider projectStubs
     */
    public function testNoPlaceholderIsLeftUnrendered(string $flavor, string $name): void
    {
        // A Volt view keeps the {{ }} of Volt, and has [[ ]] for crest (#85).
        $this->assertFalse(
            str_contains($this->render($flavor, $name), true === in_array($name, self::VOLT_VIEWS, true) ? '[[' : '{{'),
            sprintf("stub '%s' left a placeholder unrendered", $name)
        );
    }

    /**
     * @dataProvider phpStubs
     */
    public function testPhpStubsRenderToParseablePhp(string $flavor, string $name): void
    {
        try {
            // TOKEN_PARSE makes this a syntax check, not only a tokenizer run.
            $this->assertNotEmpty(token_get_all($this->render($flavor, $name), TOKEN_PARSE));
        } catch (ParseError $error) {
            $this->fail(
                sprintf("stub '%s' does not render to valid PHP: %s", $name, $error->getMessage())
            );
        }
    }

    /**
     * @dataProvider cliCopies
     */
    public function testTheCliCopiesAreTheSharedStubsWithoutTheWebLines(string $name, string $web, string $cli): void
    {
        $shared = (string) file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'shared/' . $name));

        $this->assertSame(1, substr_count($shared, $web));
        $this->assertSame(
            str_replace($web, $cli, $shared),
            (string) file_get_contents(StubPaths::packagedPath(Paths::stubs(), 'cli/' . $name))
        );
    }

    public function testTheCliProviderStubsAreTheMvcStubs(): void
    {
        // Copies, not moves (design 7.8): a provider that a team published
        // for MVC does not reach a CLI project.
        foreach (['project-provider-db', 'project-provider-db-sqlite'] as $name) {
            $this->assertFileEquals(
                StubPaths::packagedPath(Paths::stubs(), 'mvc/' . $name),
                StubPaths::packagedPath(Paths::stubs(), 'cli/' . $name)
            );
        }
    }

    public function testTheComposerStubRendersToValidJson(): void
    {
        $this->assertSame(
            [
                'type'        => 'project',
                'require'     => ['php' => '>=8.4', 'ext-phalcon' => '^5'],
                'require-dev' => ['phalcon/crest' => '^1.0'],
                'autoload'    => ['psr-4' => ['App\\' => 'src/']],
                'config'      => ['sort-packages' => true],
            ],
            json_decode($this->render('adr', 'project-composer'), true, 512, JSON_THROW_ON_ERROR)
        );
    }

    public function testTheComposeServiceRunsAnInit(): void
    {
        // php -S is not PID 1 then, so it stops on the SIGTERM of
        // `docker compose down`.
        $this->assertStringContainsString("    init: true\n", $this->render('adr', 'project-compose'));
    }

    public function testTheDockerfileGetsTheExtensionConstraintFromAPlaceholder(): void
    {
        $rendered = (new Stub(Paths::stubs(), 'adr'))->render(
            Stub::PROJECT_PREFIX . 'dockerfile',
            [...self::REPLACEMENTS, 'extensionConstraint' => '^9.9']
        );

        $this->assertStringContainsString('phalcon/cphalcon:^9.9', $rendered);
    }

    public function testTheLayoutComesOnlyFromPlaceholders(): void
    {
        // NewCommand gives the layout to the stubs. A literal copy in a stub
        // does not follow Layout, so another layout must leave no trace of
        // the default one. The bootstrap value names the front controller
        // too, so it changes with the layout.
        $layout = [
            'autoloader'   => 'deps/autoload.php',
            'bootstrap'    => "    'bootstrap' => App\\SiteFront::class,\n",
            'cliScript'    => 'run.php',
            'documentRoot' => 'web',
            'front'        => 'SiteFront',
            'port'         => '9090',
            'portVariable' => 'SITE_PORT',
            'router'       => 'router.php',
            'source'       => 'lib',
        ];

        // The document root as a path, not as a word: `public` is also a PHP
        // keyword, and the MVC front has public methods.
        $defaults = [
            '"public"',
            '/public',
            'public/',
            '.htrouter.php',
            'APP_PORT',
            'cli.php',
            'AppFront',
            'vendor/autoload.php',
            '"src/"',
            ':-8080',
            '=8080',
            'localhost:8080',
        ];

        foreach (self::packagedNames() as [$flavor, $name]) {
            $rendered = (new Stub(Paths::stubs(), $flavor))->render(
                $name,
                [...self::REPLACEMENTS, ...$layout],
                ...self::delimiters($name)
            );

            foreach ($defaults as $default) {
                $this->assertStringNotContainsString(
                    $default,
                    $rendered,
                    sprintf("stub '%s' has the literal '%s'", $name, $default)
                );
            }
        }
    }

    /**
     * @dataProvider sharedStubs
     */
    public function testTheModelProviderAndDatabaseStubsAreShared(string $name): void
    {
        $this->assertSame('shared/' . $name, (new Catalog(Paths::stubs()))->list('mvc')->entry($name));
    }

    public function testTheProjectStubsArePackaged(): void
    {
        // The set of the stubs, not their order: the lists give the order.
        $this->assertEqualsCanonicalizing(
            [
                'adr/project-front',
                'adr/project-provider-db-sqlite',
                'adr/project-provider-db',
                'adr/project-readme',
                'shared/project-compose-mariadb',
                'shared/project-compose-mysql',
                'shared/project-compose-pgsql',
                'shared/project-compose',
                'shared/project-composer',
                'shared/project-config',
                'shared/project-dockerfile',
                'shared/project-env-database',
                'shared/project-env-sqlite',
                'shared/project-env',
                'shared/project-gitignore',
                'shared/project-htrouter',
                'shared/project-index',
                'shared/project-launcher',
                'cli/project-cli',
                'cli/project-compose',
                'cli/project-dockerfile',
                'cli/project-env',
                'cli/project-front',
                'cli/project-provider-db-sqlite',
                'cli/project-provider-db',
                'cli/project-provider-dispatcher',
                'cli/project-readme',
                'mvc/project-front',
                'mvc/project-none-controller',
                'mvc/project-phtml-index',
                'mvc/project-phtml-layout',
                'mvc/project-phtml-provider',
                'mvc/project-provider-db-sqlite',
                'mvc/project-provider-db',
                'mvc/project-provider-dispatcher',
                'mvc/project-provider-url',
                'mvc/project-readme',
                'mvc/project-volt-index',
                'mvc/project-volt-layout',
                'mvc/project-volt-provider',
            ],
            array_keys(self::packagedNames())
        );
    }

    private function render(string $flavor, string $name): string
    {
        return (new Stub(Paths::stubs(), $flavor))->render($name, self::REPLACEMENTS, ...self::delimiters($name));
    }
}
