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

namespace Crest\Tests\Unit\Project;

use Crest\Flavor\Flavor;
use Crest\Process\Exceptions\NotADirectory;
use Crest\Project\Config;
use Crest\Project\Exceptions\ConfigFileNotFound;
use Crest\Project\Exceptions\ConfigNotFound;
use Crest\Project\Exceptions\FolderNotInPsr4Map;
use Crest\Project\Exceptions\RuntimeNotAnArray;
use Crest\Project\Exceptions\UnknownFlavor;
use Crest\Project\Exceptions\UnknownPath;
use Crest\Project\ProjectSelector;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function chdir;
use function file_put_contents;
use function getcwd;
use function mkdir;

final class ConfigTest extends TestCase
{
    use ScratchDirectory;

    private string $previousCwd = '';

    protected function setUp(): void
    {
        $this->makeScratchDirectory('project', 'src/Action');
        $this->previousCwd = (string) getcwd();
    }

    protected function tearDown(): void
    {
        chdir($this->previousCwd);
        $this->removeScratchDirectory();
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function viewsByFlavor(): iterable
    {
        yield 'an MVC project' => ['mvc', true];
        yield 'an ADR project' => ['adr', false];
    }

    public function testADirectoryThatDoesNotExistIsReported(): void
    {
        $this->expectException(NotADirectory::class);
        $this->expectExceptionMessage($this->root . '/missing is not a directory');

        Config::rootFor(new ProjectSelector($this->root . '/missing'));
    }

    public function testAdrGetsADefaultPathForEveryGeneratedArtifact(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp("['flavor' => 'adr']");

        $this->assertSame(
            [
                'action'     => $this->root . '/src/Action',
                'command'    => $this->root . '/src/Command',
                'middleware' => $this->root . '/src/Middleware',
                'provider'   => $this->root . '/src/Provider',
                'repository' => $this->root . '/src/Repository',
                'responder'  => $this->root . '/src/Responder',
            ],
            Config::discover(new ProjectSelector($this->root))->paths()
        );
    }

    public function testAMissingExplicitConfigFileIsReported(): void
    {
        $this->expectException(ConfigFileNotFound::class);
        $this->expectExceptionMessage($this->root . '/missing.php was not found');

        Config::discover(new ProjectSelector($this->root, $this->root . '/missing.php'));
    }

    public function testAnEmptyConfigFileMeansTheWalkUp(): void
    {
        $this->writeCrestPhp("['namespace' => 'Walked']");

        $this->assertSame(
            'Walked',
            Config::discover(new ProjectSelector($this->root . '/src/Action', ''))->namespace()
        );
    }

    public function testAnEmptyDirectoryMeansTheWorkingDirectory(): void
    {
        // `--directory="$DIR"` with an unset variable reads as absent.
        $this->writeCrestPhp();
        chdir($this->root . '/src');

        $this->assertSame($this->root, Config::discover(new ProjectSelector(''))->root());
    }

    public function testAnMvcProjectWithNoFormKeyGetsTheDefault(): void
    {
        // A project from before #56 has no `form` key in crest.php.
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents($this->root . '/crest.php', "<?php\n\nreturn ['flavor' => 'mvc'];\n");

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertSame($this->root . '/src/Forms', $config->path('form'));
        $this->assertSame('App\\Forms', $config->namespaceFor('form'));
    }

    public function testAnUnknownFlavorStopsBeforeAWrongRuntime(): void
    {
        // The flavor is read first: its error comes before the runtime error.
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp("['flavor' => 'nope', 'runtime' => 'docker']");

        $this->expectException(UnknownFlavor::class);
        $this->expectExceptionMessage("unknown flavor 'nope'");

        Config::discover(new ProjectSelector($this->root));
    }

    public function testARelativeDirectoryIsWalkedFromWhereItPoints(): void
    {
        // From project a/, `../b` names b/, which has no crest.php. The walk
        // must not come back to a/.
        mkdir($this->root . '/a');
        mkdir($this->root . '/b');
        file_put_contents($this->root . '/a/crest.php', "<?php\n\nreturn [];\n");
        chdir($this->root . '/a');

        $this->assertNull(Config::file(new ProjectSelector('../b')));
    }

    public function testAStringRuntimeIsTheRuntimeError(): void
    {
        // The origin of the service does not read a string as an array.
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp("['runtime' => 'docker']");

        $this->expectException(RuntimeNotAnArray::class);
        $this->expectExceptionMessage("'runtime' must be an array, e.g. ['type' => 'docker', 'service' => 'app']");

        Config::discover(new ProjectSelector($this->root));
    }

    public function testATemplateEngineIsReadInLowercase(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents($this->root . '/crest.php', "<?php\n\nreturn ['templateEngine' => 'Volt'];\n");

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertSame('volt', $config->templateEngine());
        $this->assertTrue($config->isDeclared('templateEngine'));
    }

    public function testAViewsPathOfFalseIsAProjectWithNoViews(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['flavor' => 'mvc', 'paths' => ['views' => false]];\n"
        );

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertFalse($config->hasViews());
        $this->assertArrayNotHasKey('views', $config->paths());
        $this->assertTrue($config->isDeclared('paths.views'));
        $this->assertSame($this->root . '/src/Controllers', $config->path('controller'));
    }

    public function testCliGetsADefaultPathForEveryGeneratedArtifact(): void
    {
        // A crest command is the same class in each flavor, so its path is in
        // each flavor. The artifacts of the other flavors are not: offering
        // them would put locations in config:show for artifacts the project
        // has no command to write.
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp("['flavor' => 'cli']");

        $this->assertSame(
            [
                'command'  => $this->root . '/src/Command',
                'model'    => $this->root . '/src/Models',
                'provider' => $this->root . '/src/Providers',
                'task'     => $this->root . '/src/Tasks',
            ],
            Config::discover(new ProjectSelector($this->root))->paths()
        );
    }

    public function testCrestPhpMayDeclareTheNamespaceExplicitly(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        mkdir($this->root . '/app/Handlers', 0o775, true);
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['flavor' => 'mvc', 'namespace' => 'Shop', "
            . "'paths' => ['action' => 'app/Handlers'], "
            . "'namespaces' => ['action' => 'Shop\\\\Handlers']];\n"
        );

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertSame(Flavor::MVC, $config->flavor());
        $this->assertSame('Shop', $config->namespace());
        $this->assertSame($this->root . '/app/Handlers', $config->path('action'));
        $this->assertSame('Shop\Handlers', $config->namespaceFor('action'));
    }

    public function testCrestPhpWithoutAComposerJsonHasAnEmptyPsr4Map(): void
    {
        // No composer.json at all: crest.php still loads, but namespaceFor()
        // has nothing to resolve against and must say so rather than guess.
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['flavor' => 'adr', 'namespace' => 'Shop'];\n"
        );

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertSame('Shop', $config->namespace());

        $this->expectException(FolderNotInPsr4Map::class);
        $this->expectExceptionMessage("no psr-4 autoload entry covers 'src/Action'");

        $config->namespaceFor('action');
    }

    public function testDeclaredNamespaceForIsStrippedOfSurroundingBackslashes(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['namespaces' => ['action' => '\\\\Shop\\\\Handlers\\\\']];\n"
        );

        $this->assertSame('Shop\Handlers', Config::discover(new ProjectSelector($this->root))->namespaceFor('action'));
    }

    public function testDeclaredNamespaceIsStrippedOfSurroundingBackslashes(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['namespace' => '\\\\Shop\\\\'];\n"
        );

        $this->assertSame('Shop', Config::discover(new ProjectSelector($this->root))->namespace());
    }

    public function testDeclaredPathIsStrippedOfSurroundingSlashes(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['paths' => ['action' => '/src/Action/']];\n"
        );

        $this->assertSame(
            $this->root . '/src/Action',
            Config::discover(new ProjectSelector($this->root))->path('action')
        );
    }

    public function testDeclaredPathsAreMergedOverTheDefaultsNotReplaced(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['flavor' => 'adr', 'paths' => ['views' => 'templates']];\n"
        );

        $config = Config::discover(new ProjectSelector($this->root));

        // The declared key is added and the default 'action' survives.
        $this->assertSame($this->root . '/templates', $config->path('views'));
        $this->assertSame($this->root . '/src/Action', $config->path('action'));
    }

    public function testDefaultsApplyWhenCrestPhpStatesNothing(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp();

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertSame(Flavor::MVC, $config->flavor());
        $this->assertSame('App', $config->namespace());
        $this->assertSame($this->root . '/src/Controllers', $config->path('controller'));
        $this->assertSame($this->root, $config->root());
        $this->assertNull($config->bootstrap());
    }

    public function testExplicitConfigFileBeatsADiscoveredOne(): void
    {
        // Both exist, so this pins the precedence rather than relying on the
        // walk-up finding nothing.
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents($this->root . '/crest.php', "<?php\n\nreturn ['namespace' => 'Discovered'];\n");
        file_put_contents($this->root . '/elsewhere.php', "<?php\n\nreturn ['namespace' => 'Explicit'];\n");

        $config = Config::discover(new ProjectSelector($this->root, $this->root . '/elsewhere.php'));

        $this->assertSame('Explicit', $config->namespace());
    }

    public function testExplicitConfigFileWins(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents(
            $this->root . '/elsewhere.php',
            "<?php\n\nreturn ['namespace' => 'Other'];\n"
        );

        $config = Config::discover(new ProjectSelector($this->root, $this->root . '/elsewhere.php'));

        $this->assertSame('Other', $config->namespace());
    }

    public function testFileIsNullWithoutCrestPhp(): void
    {
        // This repository has no crest.php above tests/_output.
        $this->assertNull(Config::file(new ProjectSelector($this->root)));
    }

    public function testFileIsTheNearestCrestPhpAbove(): void
    {
        $this->writeCrestPhp();

        $this->assertSame($this->root . '/crest.php', Config::file(new ProjectSelector($this->root . '/src/Action')));
    }

    public function testFindIsNullWithoutCrestPhp(): void
    {
        // This repository has no crest.php above tests/_output.
        $this->assertNull(Config::find(new ProjectSelector($this->root)));
    }

    public function testFindLoadsTheNearestCrestPhp(): void
    {
        $this->writeCrestPhp("['namespace' => 'Found']");

        $config = Config::find(new ProjectSelector($this->root . '/src/Action'));

        $this->assertNotNull($config);
        $this->assertSame($this->root, $config->root());
        $this->assertSame('Found', $config->namespace());
    }

    public function testFirstDeclarationWinsWhenTwoPsr4DirectoriesTie(): void
    {
        // Equal-length matches: the earlier declaration keeps the win, so the
        // comparison has to reject an equal candidate, not just a shorter one.
        file_put_contents(
            $this->root . '/composer.json',
            '{"autoload":{"psr-4":{"First\\\\":"src/Action/","Second\\\\":"src/Action/"}}}'
        );
        $this->writeCrestPhp("['flavor' => 'adr']");

        $this->assertSame('First', Config::discover(new ProjectSelector($this->root))->namespaceFor('action'));
    }

    /**
     * @dataProvider viewsByFlavor
     */
    public function testHasViewsFollowsTheDefaultPathsOfTheFlavor(string $flavor, bool $views): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents($this->root . '/crest.php', "<?php\n\nreturn ['flavor' => '" . $flavor . "'];\n");

        $this->assertSame($views, Config::discover(new ProjectSelector($this->root))->hasViews());
    }

    public function testModelsGivesTheKeyAsTheFileHasIt(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp("['models' => ['camelCase' => 'yes']]");

        // Config does not check the key, so a bad value does not stop the
        // other commands. make:model checks it (#53).
        $this->assertSame(['camelCase' => 'yes'], Config::discover(new ProjectSelector($this->root))->models());
    }

    public function testModelsIsEmptyWithNoKey(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp();

        $this->assertSame([], Config::discover(new ProjectSelector($this->root))->models());
    }

    public function testMvcGetsTheControllerPath(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents($this->root . '/crest.php', "<?php\n\nreturn ['flavor' => 'mvc'];\n");

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertSame(
            [
                'command'    => $this->root . '/src/Command',
                'controller' => $this->root . '/src/Controllers',
                'form'       => $this->root . '/src/Forms',
                'model'      => $this->root . '/src/Models',
                'module'     => $this->root . '/src/Modules',
                'provider'   => $this->root . '/src/Providers',
                'views'      => $this->root . '/themes/default',
            ],
            $config->paths()
        );
        $this->assertSame('App\\Controllers', $config->namespaceFor('controller'));
        $this->assertSame('App\\Models', $config->namespaceFor('model'));
        $this->assertSame('App\\Modules', $config->namespaceFor('module'));
        $this->assertSame('App\\Providers', $config->namespaceFor('provider'));
    }

    public function testNamespaceForDerivesFromThePsr4Pairing(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp("['flavor' => 'adr']");

        $this->assertSame('App\Action', Config::discover(new ProjectSelector($this->root))->namespaceFor('action'));
    }

    public function testNamespaceForKeepsTheLongestMatchWhenAShorterOneComesLater(): void
    {
        // Declaration order puts the deeper directory first, so the second,
        // shorter match must not displace it.
        file_put_contents(
            $this->root . '/composer.json',
            '{"autoload":{"psr-4":{"Deep\\\\":"src/Action/","App\\\\":"src/"}}}'
        );
        mkdir($this->root . '/src/Action/Company', 0o775, true);
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['paths' => ['action' => 'src/Action/Company']];\n"
        );

        $this->assertSame('Deep\Company', Config::discover(new ProjectSelector($this->root))->namespaceFor('action'));
    }

    public function testNamespaceForPrefersTheLongestMatchingPsr4Directory(): void
    {
        $this->writeComposerJson(['App\\' => 'src/', 'Deep\\' => 'src/Action/']);
        mkdir($this->root . '/src/Action/Company', 0o775, true);
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['paths' => ['action' => 'src/Action/Company']];\n"
        );

        $this->assertSame('Deep\Company', Config::discover(new ProjectSelector($this->root))->namespaceFor('action'));
    }

    public function testNamespaceForReturnsThePrefixAloneWhenThePathIsTheRoot(): void
    {
        // paths.action equals the psr-4 directory exactly, so there is no
        // remainder to append.
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['paths' => ['action' => 'src']];\n"
        );

        $this->assertSame('App', Config::discover(new ProjectSelector($this->root))->namespaceFor('action'));
    }

    public function testNamespaceForThrowsWhenNoPsr4EntryCoversThePath(): void
    {
        // The exact configuration that previously produced a silently wrong
        // namespace: an action path no autoload rule reaches.
        $this->writeComposerJson(['App\\' => 'src/']);
        mkdir($this->root . '/app/Handlers', 0o775, true);
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['namespace' => 'Shop', 'paths' => ['action' => 'app/Handlers']];\n"
        );

        $this->expectException(FolderNotInPsr4Map::class);
        $this->expectExceptionMessage("no psr-4 autoload entry covers 'app/Handlers'");

        Config::discover(new ProjectSelector($this->root))->namespaceFor('action');
    }

    public function testNamespaceForWithAnEmptyPsr4Prefix(): void
    {
        // The rest of the path follows a backslash, also after an empty prefix.
        $this->writeComposerJson(['' => 'src/']);
        $this->writeCrestPhp();

        $this->assertSame(
            '\\Controllers',
            Config::discover(new ProjectSelector($this->root))->namespaceFor('controller')
        );
    }

    public function testNonMatchingPsr4EntriesNeverBecomeTheBestMatch(): void
    {
        // The long, non-matching directory must be skipped outright; if it were
        // allowed to seed the longest-match it would beat the real 'src/'.
        file_put_contents(
            $this->root . '/composer.json',
            '{"autoload":{"psr-4":{"Long\\\\":"averylongdirectory/","App\\\\":"src/"}}}'
        );
        $this->writeCrestPhp("['flavor' => 'adr']");

        $this->assertSame('App\Action', Config::discover(new ProjectSelector($this->root))->namespaceFor('action'));
    }

    public function testNoTemplateEngineIsPhtml(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents($this->root . '/crest.php', "<?php\n\nreturn ['templateEngine' => null];\n");

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertSame('phtml', $config->templateEngine());
        $this->assertFalse($config->isDeclared('templateEngine'));
    }

    public function testPsr4DirectoryMatchOnlyCountsWholeSegments(): void
    {
        // 'src' must not be treated as covering 'srcextra' - that is a
        // different directory that happens to share a prefix.
        $this->writeComposerJson(['App\\' => 'src/']);
        mkdir($this->root . '/srcextra', 0o775, true);
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['paths' => ['action' => 'srcextra']];\n"
        );

        $this->expectException(FolderNotInPsr4Map::class);
        $this->expectExceptionMessage("no psr-4 autoload entry covers 'srcextra'");

        Config::discover(new ProjectSelector($this->root))->namespaceFor('action');
    }

    public function testRootIsTheFolderOfTheNearestCrestPhp(): void
    {
        $this->writeCrestPhp();

        $this->assertSame($this->root, Config::rootFor(new ProjectSelector($this->root . '/src/Action')));
    }

    public function testRootWithoutCrestPhpStopsWithTheInitHint(): void
    {
        $this->expectException(ConfigNotFound::class);
        $this->expectExceptionMessage("no crest.php found; run 'crest init'");

        Config::rootFor(new ProjectSelector($this->root));
    }

    public function testScanKeepsLookingAfterRejectingAShorterMatch(): void
    {
        // Order matters: a longer match sits behind a shorter one, so the
        // rejection has to skip that entry rather than end the search.
        file_put_contents(
            $this->root . '/composer.json',
            '{"autoload":{"psr-4":{"Mid\\\\":"src/Action/","App\\\\":"src/",'
            . '"Deepest\\\\":"src/Action/Company/"}}}'
        );
        mkdir($this->root . '/src/Action/Company', 0o775, true);
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['paths' => ['action' => 'src/Action/Company']];\n"
        );

        $this->assertSame('Deepest', Config::discover(new ProjectSelector($this->root))->namespaceFor('action'));
    }

    public function testTheBootstrapAndTheRuntimeAreDeclared(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp(
            "['bootstrap' => 'App\\\\Front', 'runtime' => ['type' => 'docker', 'service' => 'web']]"
        );

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertTrue($config->isDeclared('bootstrap'));
        $this->assertTrue($config->isDeclared('runtime'));
        $this->assertTrue($config->isDeclared('runtime.service'));
    }

    public function testTheConfigFileNamesTheRoot(): void
    {
        mkdir($this->root . '/elsewhere');
        file_put_contents($this->root . '/elsewhere/crest.php', "<?php\n\nreturn [];\n");

        $this->assertSame(
            $this->root . '/elsewhere',
            Config::rootFor(new ProjectSelector($this->root, $this->root . '/elsewhere/crest.php'))
        );
    }

    public function testTheDefaultPathsOfEachFlavor(): void
    {
        // The order counts: crest.php from `new` lists the paths in this order.
        $this->assertSame(
            [
                'action'     => 'src/Action',
                'command'    => 'src/Command',
                'middleware' => 'src/Middleware',
                'provider'   => 'src/Provider',
                'repository' => 'src/Repository',
                'responder'  => 'src/Responder',
            ],
            Config::defaultPaths(Flavor::ADR)
        );
        $this->assertSame(
            [
                'command'  => 'src/Command',
                'model'    => 'src/Models',
                'provider' => 'src/Providers',
                'task'     => 'src/Tasks',
            ],
            Config::defaultPaths(Flavor::CLI)
        );
        $this->assertSame(
            [
                'command'    => 'src/Command',
                'controller' => 'src/Controllers',
                'form'       => 'src/Forms',
                'model'      => 'src/Models',
                'module'     => 'src/Modules',
                'provider'   => 'src/Providers',
                'views'      => 'themes/default',
            ],
            Config::defaultPaths(Flavor::MVC)
        );
    }

    public function testTheRuntimeComesFromCrestPhp(): void
    {
        $this->writeCrestPhp("['runtime' => ['type' => 'docker', 'service' => 'web']]");

        $runtime = Config::discover(new ProjectSelector($this->root))->runtime();

        $this->assertTrue($runtime->isDocker());
        $this->assertSame('web', $runtime->service);
    }

    public function testTheSourceIsTheCrestPhp(): void
    {
        $this->writeCrestPhp();

        $this->assertSame($this->root . '/crest.php', Config::discover(new ProjectSelector($this->root))->source());
    }

    public function testTrailingSlashOnTheDirectoryIsIgnored(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp("['flavor' => 'adr']");

        $config = Config::discover(new ProjectSelector($this->root . '/'));

        $this->assertSame($this->root, $config->root());
        $this->assertSame($this->root . '/src/Action', $config->path('action'));
        $this->assertSame($this->root . '/crest.php', $config->source());
    }

    public function testUnknownFlavorThrows(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        file_put_contents(
            $this->root . '/crest.php',
            "<?php\n\nreturn ['flavor' => 'nope'];\n"
        );

        $this->expectException(UnknownFlavor::class);
        $this->expectExceptionMessage("unknown flavor 'nope'");

        Config::discover(new ProjectSelector($this->root));
    }

    public function testUnknownPathKeyThrows(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp("['flavor' => 'adr']");

        $this->expectException(UnknownPath::class);
        $this->expectExceptionMessage("unknown path 'views'");

        Config::discover(new ProjectSelector($this->root))->path('views');
    }

    public function testWithoutARuntimeKeyTheProjectRunsOnTheHost(): void
    {
        $this->writeCrestPhp();

        $this->assertFalse(Config::discover(new ProjectSelector($this->root))->runtime()->isDocker());
    }

    public function testWithoutCrestPhpItStopsWithTheInitHint(): void
    {
        // composer.json alone does not make a crest project.
        $this->writeComposerJson(['App\\' => 'src/']);

        $this->expectException(ConfigNotFound::class);
        $this->expectExceptionMessage("no crest.php found; run 'crest init'");

        Config::discover(new ProjectSelector($this->root));
    }

    public function testWithoutTheKeysNothingIsDeclared(): void
    {
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp("['runtime' => ['type' => 'docker']]");

        $config = Config::discover(new ProjectSelector($this->root));

        $this->assertFalse($config->isDeclared('bootstrap'));
        $this->assertTrue($config->isDeclared('runtime'));
        $this->assertFalse($config->isDeclared('runtime.service'));
    }
}
