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

use Crest\Command\InitCommand;
use Crest\Command\NewCommand;
use Crest\Flavor\Flavor;
use Crest\Paths;
use Crest\Project\Config;
use Crest\Project\ProjectSelector;
use Crest\Tests\Support\RunsThroughTheKernel;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function chdir;
use function dirname;
use function file_get_contents;
use function file_put_contents;
use function getcwd;
use function mkdir;
use function rmdir;
use function str_replace;
use function unlink;

use const PHP_EOL;

/**
 * The scratch root is a composer project with `App\ => src/` and no
 * crest.php. The tests run from it, so a wrong walk cannot write into this
 * repository.
 */
final class InitCommandTest extends TestCase
{
    use RunsThroughTheKernel;
    use ScratchDirectory;

    /**
     * The services of vokuro-adr: app, mysql, mailpit.
     */
    private const VOKURO_COMPOSE = "services:\n"
        . "  app:\n"
        . "    build: .\n"
        . "  mysql:\n"
        . "    image: mysql\n"
        . "  mailpit:\n"
        . "    image: mailpit\n";

    private string $previousCwd = '';

    protected function setUp(): void
    {
        $this->makeScratchDirectory('init', 'src/Action');
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->captureStreams();

        $this->previousCwd = (string) getcwd();
        chdir($this->root);
    }

    protected function tearDown(): void
    {
        chdir($this->previousCwd);

        $this->closeStreams();
        $this->removeScratchDirectory();
    }

    /**
     * A .volt file in the views folder, or in a folder in it.
     *
     * @return iterable<string, array{string}>
     */
    public static function voltViews(): iterable
    {
        yield 'the layout' => ['index.volt'];
        yield 'a view of a controller' => ['index/index.volt'];
    }

    public function testACliAnswerWritesTheCliPaths(): void
    {
        // The scratch root has src/Action: the proposal is adr. A CLI project
        // has models: camelCase false keeps their property names (#12).
        file_put_contents($this->root . '/src/AppFront.php', "<?php\n");

        $this->assertSame(0, $this->init(['--flavor', 'cli']));

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertSame(Flavor::CLI, $config->flavor());
        $this->assertSame('App\\AppFront', $config->bootstrap());
        $this->assertSame($this->root . '/src/Command', $config->path('command'));
        $this->assertSame($this->root . '/src/Models', $config->path('model'));
        $this->assertSame($this->root . '/src/Providers', $config->path('provider'));
        $this->assertSame($this->root . '/src/Tasks', $config->path('task'));
        $this->assertTrue($config->isDeclared('paths.task'));
        $this->assertSame(['camelCase' => false, 'getSet' => false, 'classes' => []], $config->models());
    }

    public function testACliProjectFromNewGetsTheSameCrestPhp(): void
    {
        // new --flavor cli writes src/Providers and src/Tasks: init proposes
        // cli and the front of the project.
        $this->runThroughKernel('new', NewCommand::class, ['tool', '--flavor', 'cli', '--directory', $this->root]);

        $written = (string) file_get_contents($this->root . '/tool/crest.php');

        unlink($this->root . '/tool/crest.php');

        $this->assertSame(0, $this->init(['--directory', $this->root . '/tool']));
        $this->assertSame($written, (string) file_get_contents($this->root . '/tool/crest.php'));
        $this->assertStringContainsString("'flavor'    => 'cli',", $written);
        $this->assertStringContainsString("'bootstrap' => App\\AppFront::class,", $written);
    }

    public function testAComposerJsonWithoutAUsablePsr4EntryStops(): void
    {
        $this->writeComposerJson(['Ghost\\' => 'missing/']);

        $this->assertSame(1, $this->init([]));
        $this->assertSame(
            'crest: no usable psr-4 autoload entry found in composer.json; '
            . "these psr-4 directories do not exist: 'missing'" . PHP_EOL,
            $this->readStderr()
        );
        $this->assertFileDoesNotExist($this->root . '/crest.php');
    }

    public function testADatabaseAnswerAddsTheDatabase(): void
    {
        // #95: the last question. The questions: namespace, flavor, front
        // controller, the six ADR paths, runtime, database.
        $this->answers("\n\n\n\n\n\n\n\n\n\nsqlite\n");

        $this->assertSame(0, $this->init([], true));
        $this->assertFileExists($this->root . '/src/Provider/DbProvider.php');
        $this->assertFileExists($this->root . '/storage/database.sqlite');
    }

    public function testADatabaseIsAddedAfterCrestPhp(): void
    {
        // #95: the work of make:database, from the crest.php that init writes.
        // The scratch project has no front controller, so no front line (#97).
        $this->assertSame(0, $this->init(['--flavor', 'mvc', '--database', 'sqlite']));

        $stdout = $this->readStdout();

        $this->assertStringStartsWith(
            'Created ' . $this->root . '/crest.php' . PHP_EOL
            . 'Next: composer require --dev phalcon/crest' . PHP_EOL
            . 'Created ' . $this->root . '/src/Providers/DbProvider.php' . PHP_EOL
            . 'Created ' . $this->root . '/storage/database.sqlite' . PHP_EOL,
            $stdout
        );
        $this->assertStringContainsString(
            '    $di->register(new \App\Providers\DbProvider($projectRoot));' . PHP_EOL,
            $stdout
        );
        $this->assertStringEndsWith('Then crest make:model <table> reads it.' . PHP_EOL, $stdout);
        $this->assertSame(Flavor::MVC, Config::discover(new ProjectSelector($this->root))->flavor());
    }

    public function testADatabaseUsesTheFlavorOfTheWrittenCrestPhp(): void
    {
        // The work of make:database reads crest.php (#95). A project copy of
        // the config stub with a fixed flavor gives that flavor, and the
        // stubs of the database are the stubs of that flavor.
        $stub = (string) file_get_contents(Paths::stubs() . '/shared/project-config.stub');

        mkdir($this->root . '/resources/stubs/shared', 0o775, true);
        file_put_contents(
            $this->root . '/resources/stubs/shared/project-config.stub',
            str_replace("'{{ flavor }}'", "'mvc'", $stub)
        );

        $this->assertSame(0, $this->init(['--flavor', 'adr', '--database', 'sqlite']));
        $this->assertSame(Flavor::MVC, Config::discover(new ProjectSelector($this->root))->flavor());
        $this->assertStringContainsString(
            'final class DbProvider implements ServiceProviderInterface',
            (string) file_get_contents($this->root . '/src/Provider/DbProvider.php')
        );
    }

    public function testADirectoryThatDoesNotExistIsReported(): void
    {
        // A walk up from it would find the composer.json of the scratch root.
        $this->assertSame(1, $this->init(['--directory', $this->root . '/missing']));
        $this->assertSame(
            'crest: ' . $this->root . '/missing is not a directory' . PHP_EOL,
            $this->readStderr()
        );
        $this->assertFileDoesNotExist($this->root . '/crest.php');
    }

    public function testAGivenDatabaseIgnoresTheCase(): void
    {
        $this->assertSame(0, $this->init(['--flavor', 'mvc', '--database', 'SQLite']));
        $this->assertFileExists($this->root . '/storage/database.sqlite');
    }

    public function testAGivenFlavorAnswersTheQuestion(): void
    {
        // The scratch root has src/Action: the proposal is adr.
        $this->assertSame(0, $this->init(['--flavor', 'mvc']));

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertSame(Flavor::MVC, $config->flavor());
        $this->assertSame($this->root . '/src/Controllers', $config->path('controller'));
        $this->assertTrue($config->isDeclared('paths.views'));
    }

    public function testAGivenFlavorIgnoresTheCase(): void
    {
        $this->assertSame(0, $this->init(['--flavor', 'MVC']));
        $this->assertSame(Flavor::MVC, Config::discover(new ProjectSelector($this->root))->flavor());
    }

    public function testAMicroAnswerWritesTheMicroPaths(): void
    {
        // The scratch root has src/Action: the proposal is adr. A Micro
        // project has models: camelCase false keeps their property names (#17).
        file_put_contents($this->root . '/src/AppFront.php', "<?php\n");

        $this->assertSame(0, $this->init(['--flavor', 'micro']));

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertSame(Flavor::MICRO, $config->flavor());
        $this->assertSame('App\\AppFront', $config->bootstrap());
        $this->assertSame($this->root . '/src/Handlers', $config->path('handler'));
        $this->assertSame($this->root . '/src/Middleware', $config->path('middleware'));
        $this->assertSame($this->root . '/src/Models', $config->path('model'));
        $this->assertSame($this->root . '/src/Providers', $config->path('provider'));
        $this->assertTrue($config->isDeclared('paths.handler'));
        $this->assertFalse($config->hasViews());
        $this->assertSame(['camelCase' => false, 'getSet' => false, 'classes' => []], $config->models());
    }

    public function testAnAdrCrestPhpHasNoModelsKey(): void
    {
        $this->assertSame(0, $this->init([]));
        $this->assertStringNotContainsString("'models'", (string) file_get_contents($this->root . '/crest.php'));
    }

    public function testAnAppServiceNamedDatabaseStopsBeforeCrestPhp(): void
    {
        // #96: the first service is the proposal, and compose would have one
        // service for two, as in `crest new`.
        file_put_contents($this->root . '/docker-compose.yml', "services:\n  database:\n    image: mysql\n");

        $this->assertSame(1, $this->init(['--flavor', 'mvc', '--database', 'mysql']));
        $this->assertSame(
            "crest: the service 'database' is the name of the database service; choose another service name"
            . PHP_EOL,
            $this->readStderr()
        );
        $this->assertFileDoesNotExist($this->root . '/crest.php');
        $this->assertFileDoesNotExist($this->root . '/src/Providers/DbProvider.php');
    }

    public function testAnExistingCrestPhpIsKept(): void
    {
        $this->writeCrestPhp("['namespace' => 'Kept']");

        $this->assertSame(1, $this->init([]));
        $this->assertSame(
            'crest: ' . $this->root . '/crest.php exists; pass --force to overwrite' . PHP_EOL,
            $this->readStderr()
        );
        $this->assertSame('Kept', Config::discover(new ProjectSelector($this->root))->namespace());
    }

    public function testAnExistingDbProviderStopsBeforeCrestPhp(): void
    {
        // A run that stops changes nothing.
        mkdir($this->root . '/src/Providers', 0o775, true);
        file_put_contents($this->root . '/src/Providers/DbProvider.php', 'mine');

        $this->assertSame(1, $this->init(['--flavor', 'mvc', '--database', 'sqlite']));
        $this->assertSame(
            'crest: ' . $this->root . '/src/Providers/DbProvider.php already exists; pass --force to overwrite'
            . PHP_EOL,
            $this->readStderr()
        );
        $this->assertFileDoesNotExist($this->root . '/crest.php');
        $this->assertFileDoesNotExist($this->root . '/storage/database.sqlite');
        $this->assertSame('mine', (string) file_get_contents($this->root . '/src/Providers/DbProvider.php'));
    }

    public function testAnMvcAnswerAsksForTheMvcPaths(): void
    {
        // The questions: namespace, flavor, front controller, the seven MVC
        // paths, runtime, database.
        $this->answers("\nmvc\n\n\n\n\n\n\n\n\n\n\n");

        $this->assertSame(0, $this->init([], true));
        $this->assertStringContainsString(
            'command folder (does not exist yet) [src/Command]: '
            . 'controller folder (does not exist yet) [src/Controllers]: '
            . 'form folder (does not exist yet) [src/Forms]: '
            . 'model folder (does not exist yet) [src/Models]: '
            . 'module folder (does not exist yet) [src/Modules]: '
            . 'provider folder (does not exist yet) [src/Providers]: '
            . 'views folder (does not exist yet), or none for no views [themes/default]: ',
            $this->readStderr()
        );
        $this->assertSame(Flavor::MVC, Config::discover(new ProjectSelector($this->root))->flavor());
    }

    public function testAnMvcAnswerOfNoneForTheViewsIsAProjectWithNoViews(): void
    {
        // The questions: namespace, flavor, front controller, six MVC paths,
        // none for the views, runtime, database.
        $this->answers("\nmvc\n\n\n\n\n\n\n\nnone\n\n\n");

        $this->assertSame(0, $this->init([], true));
        $this->assertStringContainsString(
            "        'views'      => false,\n",
            (string) file_get_contents($this->root . '/crest.php')
        );
        $this->assertFalse(Config::discover(new ProjectSelector($this->root))->hasViews());
    }

    public function testAnMvcCrestPhpKeepsThePropertyNames(): void
    {
        // An existing project has models: camelCase false keeps their names,
        // and getSet false keeps their public properties (#70). init asks no
        // question for them.
        $this->assertSame(0, $this->init(['--flavor', 'mvc']));
        $this->assertSame(
            ['camelCase' => false, 'getSet' => false, 'classes' => []],
            Config::discover(new ProjectSelector($this->root))->models()
        );
    }

    public function testAnMvcProjectFromNewGetsTheSameCrestPhp(): void
    {
        $this->runThroughKernel('new', NewCommand::class, ['shop', '--flavor', 'mvc', '--directory', $this->root]);

        $written = (string) file_get_contents($this->root . '/shop/crest.php');

        unlink($this->root . '/shop/crest.php');

        $this->assertSame(0, $this->init(['--directory', $this->root . '/shop']));
        $this->assertSame($written, (string) file_get_contents($this->root . '/shop/crest.php'));
    }

    public function testAnMvcProjectLikeVokuroGetsTheMvcPaths(): void
    {
        // The layout of vokuro: no AppFront, and the views in themes/vokuro.
        rmdir($this->root . '/src/Action');
        mkdir($this->root . '/src/Controllers');
        mkdir($this->root . '/src/Providers');
        mkdir($this->root . '/themes/vokuro', 0o775, true);
        file_put_contents($this->root . '/src/Application.php', "<?php\n");
        file_put_contents($this->root . '/docker-compose.yml', self::VOKURO_COMPOSE);
        $this->writeComposerJson(['Vokuro\\' => 'src/']);

        $this->assertSame(0, $this->init(['-n'], true));

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertSame(Flavor::MVC, $config->flavor());
        $this->assertNull($config->bootstrap());
        $this->assertSame('Vokuro\\Controllers', $config->namespaceFor('controller'));
        $this->assertSame($this->root . '/src/Providers', $config->path('provider'));
        $this->assertSame($this->root . '/themes/vokuro', $config->path('views'));
        $this->assertTrue($config->runtime()->isDocker());
        $this->assertSame('app', $config->runtime()->service);
    }

    public function testAnUnknownDatabaseStopsBeforeTheQuestions(): void
    {
        $this->assertSame(1, $this->init(['--database', 'oracle'], true));
        $this->assertSame(
            "crest: unknown database 'oracle'; expected none, mariadb, mysql, pgsql or sqlite" . PHP_EOL,
            $this->readStderr()
        );
        $this->assertFileDoesNotExist($this->root . '/crest.php');
    }

    public function testAnUnknownFlavorStopsBeforeTheExistingCrestPhp(): void
    {
        // The kernel checks the rules of the command before handle().
        $this->writeCrestPhp("['namespace' => 'Kept']");

        $this->assertSame(1, $this->init(['--flavor', 'api']));
        $this->assertSame(
            "crest: unknown flavor 'api'; expected mvc, adr, cli or micro" . PHP_EOL,
            $this->readStderr()
        );
        $this->assertSame('Kept', Config::discover(new ProjectSelector($this->root))->namespace());
    }

    public function testAnUnknownFlavorStopsBeforeTheQuestions(): void
    {
        // Interactive, with no answers: a question would show on stderr.
        $this->assertSame(1, $this->init(['--flavor', 'api'], true));
        $this->assertSame(
            "crest: unknown flavor 'api'; expected mvc, adr, cli or micro" . PHP_EOL,
            $this->readStderr()
        );
        $this->assertFileDoesNotExist($this->root . '/crest.php');
    }

    public function testAParentCrestPhpDoesNotStopInit(): void
    {
        // A crest.php in a parent folder, for example the home folder. init
        // writes into the nearest composer project.
        $this->writeCrestPhp();
        mkdir($this->root . '/inner/src', 0o775, true);
        file_put_contents($this->root . '/inner/composer.json', '{"autoload":{"psr-4":{"Inner\\\\":"src/"}}}');

        $this->assertSame(0, $this->init(['--directory', $this->root . '/inner']));
        $this->assertSame('Inner', Config::discover(new ProjectSelector($this->root . '/inner'))->namespace());
    }

    public function testAProjectCopyOfTheConfigStubWinsForAnMvcInit(): void
    {
        $stub = (string) file_get_contents(Paths::stubs() . '/shared/project-config.stub');

        mkdir($this->root . '/resources/stubs/mvc', 0o775, true);
        file_put_contents(
            $this->root . '/resources/stubs/mvc/project-config.stub',
            str_replace('Crest configuration.', 'Crest configuration of the MVC copy.', $stub)
        );

        $this->assertSame(0, $this->init(['--flavor', 'mvc']));
        $this->assertStringContainsString(
            'Crest configuration of the MVC copy.',
            (string) file_get_contents($this->root . '/crest.php')
        );
    }

    public function testAProjectFromNewGetsTheSameCrestPhp(): void
    {
        $this->runThroughKernel('new', NewCommand::class, ['shop', '--directory', $this->root]);

        $written = (string) file_get_contents($this->root . '/shop/crest.php');

        unlink($this->root . '/shop/crest.php');

        $this->assertSame(0, $this->init(['--directory', $this->root . '/shop']));
        $this->assertSame($written, (string) file_get_contents($this->root . '/shop/crest.php'));
    }

    public function testAProjectThatRequiresCrestGetsNoNextStep(): void
    {
        file_put_contents(
            $this->root . '/composer.json',
            '{"autoload":{"psr-4":{"App\\\\":"src/"}},"require-dev":{"phalcon/crest":"dev-master"}}'
        );

        $this->init([]);

        $this->assertSame('Created ' . $this->root . '/crest.php' . PHP_EOL, $this->readStdout());
    }

    public function testAProjectWithAHandlersFolderGivesMicro(): void
    {
        rmdir($this->root . '/src/Action');
        mkdir($this->root . '/src/Handlers');

        $this->assertSame(0, $this->init([]));
        $this->assertSame(Flavor::MICRO, Config::discover(new ProjectSelector($this->root))->flavor());
    }

    public function testAProjectWithATasksFolderGivesCli(): void
    {
        rmdir($this->root . '/src/Action');
        mkdir($this->root . '/src/Tasks');

        $this->assertSame(0, $this->init([]));
        $this->assertSame(Flavor::CLI, Config::discover(new ProjectSelector($this->root))->flavor());
    }

    public function testAProjectWithNoFlavorFoldersGivesMvc(): void
    {
        rmdir($this->root . '/src/Action');

        $this->assertSame(0, $this->init(['-n']));
        $this->assertStringContainsString(
            "'flavor'    => 'mvc',",
            (string) file_get_contents($this->root . '/crest.php')
        );
    }

    public function testAProjectWithNoViewsIsNotVoltForAVoltFileElsewhere(): void
    {
        // #85: with no views folder, init looks for no .volt file.
        mkdir($this->root . '/docs', 0o775, true);
        file_put_contents($this->root . '/docs/page.volt', '{{ content() }}');
        $this->answers("\nmvc\n\n\n\n\n\n\n\nnone\n\n\n");

        $this->assertSame(0, $this->init([], true));
        $this->assertStringNotContainsString('templateEngine', (string) file_get_contents($this->root . '/crest.php'));
    }

    public function testAVokuroLikeProjectGetsAWorkingCrestPhp(): void
    {
        $this->writeComposerJson(['Vokuro\\' => 'src/']);
        file_put_contents($this->root . '/src/AppFront.php', "<?php\n");
        file_put_contents($this->root . '/docker-compose.yml', self::VOKURO_COMPOSE);

        $status = $this->init([]);
        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertSame(0, $status);
        $this->assertSame('Vokuro', $config->namespace());
        $this->assertSame('Vokuro\\AppFront', $config->bootstrap());
        $this->assertSame('Vokuro\\Action', $config->namespaceFor('action'));
        $this->assertSame($this->root . '/src/Responder', $config->path('responder'));
        $this->assertTrue($config->runtime()->isDocker());
        $this->assertSame('app', $config->runtime()->service);
        $this->assertSame(
            'Created ' . $this->root . '/crest.php' . PHP_EOL
            . 'Next: docker compose exec app composer require --dev phalcon/crest' . PHP_EOL,
            $this->readStdout()
        );
    }

    /**
     * @dataProvider voltViews
     */
    public function testAVoltFileInTheViewsGivesTheVoltEngine(string $view): void
    {
        // #85: init asks no question; the views of the project tell.
        mkdir(dirname($this->root . '/themes/default/' . $view), 0o775, true);
        file_put_contents($this->root . '/themes/default/' . $view, '{{ content() }}');

        $this->assertSame(0, $this->init(['--flavor', 'mvc']));
        $this->assertSame('volt', Config::discover(new ProjectSelector($this->root))->templateEngine());
    }

    public function testDefinitionNamesItselfInit(): void
    {
        $this->assertSame('init', (new InitCommand())->define()->getName());
    }

    public function testForceOverwritesCrestPhp(): void
    {
        $this->writeCrestPhp("['namespace' => 'Old']");

        $this->assertSame(0, $this->init(['--force']));
        $this->assertSame('App', Config::discover(new ProjectSelector($this->root))->namespace());
    }

    public function testForceWritesAnExistingDbProviderAgain(): void
    {
        mkdir($this->root . '/src/Providers', 0o775, true);
        file_put_contents($this->root . '/src/Providers/DbProvider.php', 'stale');

        $this->assertSame(0, $this->init(['--flavor', 'mvc', '--database', 'sqlite', '--force']));
        $this->assertStringContainsString(
            'final class DbProvider',
            (string) file_get_contents($this->root . '/src/Providers/DbProvider.php')
        );
    }

    public function testInteractiveAnswersAreWritten(): void
    {
        // The questions: namespace, flavor, front controller, the six paths,
        // runtime, the service for docker, and the database. The namespace is
        // in the psr-4 map.
        $this->answers("App\\Shop\nadr\nApp\\Shop\\Front\n\nsrc/Shop/Commands\n\n\n\n\ndocker\nweb\n\n");

        $status = $this->init([], true);
        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertSame(0, $status);
        $this->assertSame('App\\Shop', $config->namespace());
        $this->assertSame('App\\Shop\\Front', $config->bootstrap());
        $this->assertSame($this->root . '/src/Shop/Action', $config->path('action'));
        $this->assertSame($this->root . '/src/Shop/Commands', $config->path('command'));
        $this->assertSame('web', $config->runtime()->service);
    }

    public function testNoDatabaseWritesNoProvider(): void
    {
        // The default answer is none, as in `crest new`.
        $this->assertSame(0, $this->init(['--flavor', 'adr']));
        $this->assertFileDoesNotExist($this->root . '/src/Provider/DbProvider.php');
        $this->assertStringNotContainsString('DbProvider', $this->readStdout());
    }

    public function testNoInteractionWritesTheProposals(): void
    {
        $this->answers("Other\n");

        $this->assertSame(0, $this->init(['-n'], true));
        $this->assertSame('App', Config::discover(new ProjectSelector($this->root))->namespace());
    }

    public function testNoneWritesNoFrontController(): void
    {
        file_put_contents($this->root . '/src/AppFront.php', "<?php\n");
        $this->answers("\n\nnone\n\n\n\n\n\n\n\n\n");

        $this->assertSame(0, $this->init([], true));
        $this->assertNull(Config::discover(new ProjectSelector($this->root))->bootstrap());
    }

    public function testNoVoltFileGivesNoTemplateEngineKey(): void
    {
        mkdir($this->root . '/themes/default', 0o775, true);
        file_put_contents($this->root . '/themes/default/index.phtml', '<?= $this->getContent() ?>');

        $this->assertSame(0, $this->init(['--flavor', 'mvc']));
        $this->assertStringNotContainsString('templateEngine', (string) file_get_contents($this->root . '/crest.php'));
    }

    public function testTheEndOfInputWritesNothing(): void
    {
        // Ctrl+D at the first question.
        $this->assertSame(1, $this->init([], true));
        $this->assertStringEndsWith('crest: no answer; input ended' . PHP_EOL, $this->readStderr());
        $this->assertFileDoesNotExist($this->root . '/crest.php');
    }

    public function testTheFlavorProposalFollowsTheNamespace(): void
    {
        $this->writeComposerJson(['App\\' => 'src/', 'Admin\\' => 'admin/']);
        mkdir($this->root . '/admin/Controllers', 0o775, true);
        // The questions: namespace, flavor, front controller, the seven MVC
        // paths, runtime, database.
        $this->answers("Admin\n\n\n\n\n\n\n\n\n\n\n\n");

        $this->assertSame(0, $this->init([], true));
        $this->assertStringStartsWith(
            'Root namespace [App]: Flavor (mvc, adr, cli, micro) [mvc]: ',
            $this->readStderr()
        );
        $this->assertSame(Flavor::MVC, Config::discover(new ProjectSelector($this->root))->flavor());
    }

    public function testTheQuestionsComeInOrder(): void
    {
        $this->answers("\n\n\n\n\n\n\n\n\n\n\n");

        $this->init([], true);

        $this->assertSame(
            'Root namespace [App]: '
            . 'Flavor (mvc, adr, cli, micro) [adr]: '
            . 'Front controller class (none for no front controller): '
            . 'action folder (exists) [src/Action]: '
            . 'command folder (does not exist yet) [src/Command]: '
            . 'middleware folder (does not exist yet) [src/Middleware]: '
            . 'provider folder (does not exist yet) [src/Provider]: '
            . 'repository folder (does not exist yet) [src/Repository]: '
            . 'responder folder (does not exist yet) [src/Responder]: '
            . 'Runtime (host, docker) [host]: '
            . 'Database (none, mariadb, mysql, pgsql, sqlite) [none]: ',
            $this->readStderr()
        );
    }

    public function testWithoutComposerJsonInitStops(): void
    {
        // From the filesystem root: a walk up from the scratch folder finds
        // the composer.json of this repository.
        $this->assertSame(1, $this->init(['--directory', '/']));
        $this->assertSame(
            'crest: no composer.json found; crest init needs a composer project' . PHP_EOL,
            $this->readStderr()
        );
    }

    /**
     * @param list<string> $tokens
     */
    private function init(array $tokens, bool $interactive = false): int
    {
        return $this->runThroughKernel('init', InitCommand::class, $tokens, $interactive);
    }
}
