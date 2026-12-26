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

namespace Crest\Tests\Unit\Creation;

use Crest\Creation\Skeletons;
use Crest\Creation\Survey;
use Crest\Flavor\Flavor;
use Crest\Project\Exceptions\NoUsablePsr4Entry;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function array_map;
use function chmod;
use function file_put_contents;
use function is_readable;
use function mkdir;

final class SurveyTest extends TestCase
{
    use ScratchDirectory;

    /**
     * The flavors that init compares, in the order of Skeletons::flavors().
     */
    private const FLAVORS = [Flavor::ADR, Flavor::MVC];

    /**
     * The services of vokuro-adr: app, mysql, mailpit.
     */
    private const VOKURO_COMPOSE = "services:\n"
        . "  app:\n"
        . "    build:\n"
        . "      context: .\n"
        . "    volumes:\n"
        . "      - .:/srv\n"
        . "  mysql:\n"
        . "    image: mysql:8.0\n"
        . "  mailpit:\n"
        . "    image: axllent/mailpit\n";

    protected function setUp(): void
    {
        $this->makeScratchDirectory('survey', 'src');
        $this->writeComposerJson(['App\\' => 'src/']);
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    /**
     * The folders of the project, and the flavor that `init` proposes: the
     * flavors of `new`, in their order (#12).
     *
     * @return iterable<string, array{list<string>, Flavor}>
     */
    public static function cliFolders(): iterable
    {
        yield 'tasks and models' => [['src/Tasks', 'src/Models'], Flavor::CLI];
        yield 'three against three' => [['src/Controllers', 'src/Models', 'src/Providers', 'src/Tasks'], Flavor::MVC];
        yield 'models and providers' => [['src/Models', 'src/Providers'], Flavor::MVC];
    }

    /**
     * The folders of the project, and the flavor that `init` proposes (#17).
     * ADR also has src/Middleware.
     *
     * @return iterable<string, array{list<string>, Flavor}>
     */
    public static function microFolders(): iterable
    {
        yield 'handlers and models' => [['src/Handlers', 'src/Models'], Flavor::MICRO];
        yield 'handlers, middleware and providers' => [
            ['src/Handlers', 'src/Middleware', 'src/Providers'],
            Flavor::MICRO,
        ];
        yield 'an mvc application' => [['src/Controllers', 'src/Models', 'src/Providers'], Flavor::MVC];
        yield 'an mvc application with handlers and middleware' => [
            ['src/Controllers', 'src/Handlers', 'src/Middleware', 'src/Models', 'src/Providers'],
            Flavor::MVC,
        ];
        yield 'controllers, handlers, middleware and models' => [
            ['src/Controllers', 'src/Handlers', 'src/Middleware', 'src/Models'],
            Flavor::MVC,
        ];
        yield 'models and providers' => [['src/Models', 'src/Providers'], Flavor::MVC];
    }

    /**
     * @param list<string> $folders
     *
     * @dataProvider cliFolders
     */
    public function testACliProjectIsFoundByItsFolders(array $folders, Flavor $expected): void
    {
        foreach ($folders as $folder) {
            mkdir($this->root . '/' . $folder);
        }

        $this->assertSame(
            $expected,
            Survey::flavor($this->root, 'src', array_map(Flavor::from(...), Skeletons::flavors()))
        );
    }

    public function testAComposeFileWithoutAnAppServiceUsesTheFirstService(): void
    {
        file_put_contents(
            $this->root . '/docker-compose.yml',
            "services:\n  web:\n    image: php\n  db:\n    image: mysql\n"
        );

        $this->assertSame('web', Survey::settings($this->root, self::FLAVORS)->runtime->service);
    }

    public function testAFileInThemesIsNotAFolder(): void
    {
        mkdir($this->root . '/themes/vokuro', 0o775, true);
        file_put_contents($this->root . '/themes/readme.md', "Themes\n");

        $this->assertSame('themes/vokuro', Survey::paths($this->root, 'src', Flavor::MVC)['views']);
    }

    public function testAFormsFolderCountsForMvc(): void
    {
        mkdir($this->root . '/src/Forms');

        $this->assertSame(Flavor::MVC, Survey::flavor($this->root, 'src', [Flavor::ADR, Flavor::MVC]));
    }

    public function testAHiddenFolderInThemesDoesNotCount(): void
    {
        mkdir($this->root . '/themes/vokuro', 0o775, true);
        mkdir($this->root . '/themes/.git');

        $this->assertSame('themes/vokuro', Survey::paths($this->root, 'src', Flavor::MVC)['views']);
    }

    /**
     * @param list<string> $folders
     *
     * @dataProvider microFolders
     */
    public function testAMicroProjectIsFoundByItsFolders(array $folders, Flavor $expected): void
    {
        foreach ($folders as $folder) {
            mkdir($this->root . '/' . $folder);
        }

        $this->assertSame(
            $expected,
            Survey::flavor($this->root, 'src', array_map(Flavor::from(...), Skeletons::flavors()))
        );
    }

    public function testAnExistingDefaultThemeWins(): void
    {
        mkdir($this->root . '/themes/default', 0o775, true);
        mkdir($this->root . '/themes/vokuro');

        $this->assertSame('themes/default', Survey::paths($this->root, 'src', Flavor::MVC)['views']);
    }

    public function testAnUnreadableThemesFolderGivesTheDefault(): void
    {
        // No PHP warning: PHPUnit fails a test that causes one.
        mkdir($this->root . '/themes/vokuro', 0o775, true);
        chmod($this->root . '/themes', 0o000);

        try {
            // root can read a folder with mode 000, and Windows does not
            // use the mode of a folder: the test proves nothing then.
            if (true === is_readable($this->root . '/themes')) {
                $this->markTestSkipped('this user can read a folder with mode 000');
            }

            $views = Survey::paths($this->root, 'src', Flavor::MVC)['views'];
        } finally {
            // The scratch folder can be removed only with its mode back.
            chmod($this->root . '/themes', 0o775);
        }

        $this->assertSame('themes/default', $views);
    }

    public function testAThemesFileGivesTheDefault(): void
    {
        file_put_contents($this->root . '/themes', "not a folder\n");

        $this->assertSame('themes/default', Survey::paths($this->root, 'src', Flavor::MVC)['views']);
    }

    public function testATieGivesTheFirstFlavor(): void
    {
        mkdir($this->root . '/src/Action');
        mkdir($this->root . '/src/Controllers');

        $this->assertSame(Flavor::ADR, Survey::flavor($this->root, 'src', self::FLAVORS));
        $this->assertSame(Flavor::MVC, Survey::flavor($this->root, 'src', [Flavor::MVC, Flavor::ADR]));
    }

    public function testAVokuroLikeProject(): void
    {
        $this->writeComposerJson(['Vokuro\\' => 'src/']);
        file_put_contents($this->root . '/src/AppFront.php', "<?php\n");
        file_put_contents($this->root . '/docker-compose.yml', self::VOKURO_COMPOSE);

        $settings = Survey::settings($this->root, self::FLAVORS);

        $this->assertSame('Vokuro', $settings->namespace);
        $this->assertSame('Vokuro\\AppFront', $settings->bootstrap);
        $this->assertSame('src/Action', $settings->paths['action']);
        $this->assertTrue($settings->runtime->isDocker());
        $this->assertSame('app', $settings->runtime->service);
    }

    public function testMoreFoldersWin(): void
    {
        mkdir($this->root . '/src/Action');
        mkdir($this->root . '/src/Controllers');
        mkdir($this->root . '/src/Providers');

        $this->assertSame(Flavor::MVC, Survey::flavor($this->root, 'src', self::FLAVORS));
    }

    public function testNoComposerJsonStops(): void
    {
        $this->expectException(NoUsablePsr4Entry::class);
        $this->expectExceptionMessage(
            'no usable psr-4 autoload entry found in composer.json; add one, e.g. "App\\\\": "app/", '
            . "run 'composer dump-autoload', then run 'crest init'"
        );

        Survey::settings($this->root . '/src', self::FLAVORS);
    }

    public function testNoFrontControllerFileGivesNoBootstrap(): void
    {
        $this->assertNull(Survey::settings($this->root, self::FLAVORS)->bootstrap);
    }

    public function testNoSignsGiveAdr(): void
    {
        $this->assertSame(Flavor::ADR, Survey::flavor($this->root, 'src', self::FLAVORS));
    }

    public function testNoThemesFolderGivesTheDefault(): void
    {
        $this->assertSame('themes/default', Survey::paths($this->root, 'src', Flavor::MVC)['views']);
    }

    public function testNoUsablePsr4EntryNamesEveryMissingDirectory(): void
    {
        $this->writeComposerJson(['Ghost\\' => 'missing/', 'Other\\' => 'lib']);

        $this->expectException(NoUsablePsr4Entry::class);
        $this->expectExceptionMessage(
            'no usable psr-4 autoload entry found in composer.json; '
            . "these psr-4 directories do not exist: 'missing', 'lib'"
        );

        Survey::settings($this->root, self::FLAVORS);
    }

    public function testOnlyAHiddenFolderInThemesGivesTheDefault(): void
    {
        mkdir($this->root . '/themes/.cache', 0o775, true);

        $this->assertSame('themes/default', Survey::paths($this->root, 'src', Flavor::MVC)['views']);
    }

    public function testSurroundingSlashesAreIgnored(): void
    {
        file_put_contents($this->root . '/composer.json', '{"autoload":{"psr-4":{"App\\\\":"/src/"}}}');

        $settings = Survey::settings($this->root, self::FLAVORS);

        $this->assertSame('App', $settings->namespace);
        $this->assertSame('src/Action', $settings->paths['action']);
    }

    public function testTheFirstPsr4EntryWithAFolderWins(): void
    {
        $this->writeComposerJson(['Ghost\\' => 'missing/', 'App\\' => 'src/']);

        $this->assertSame('App', Survey::settings($this->root, self::FLAVORS)->namespace);
    }

    public function testTheFrontControllerFollowsTheFolder(): void
    {
        mkdir($this->root . '/src/Api');
        file_put_contents($this->root . '/src/Api/AppFront.php', "<?php\n");

        $this->assertSame('App\\Api\\AppFront', Survey::bootstrap($this->root, 'App\\Api', 'src/Api'));
        $this->assertNull(Survey::bootstrap($this->root, 'App', 'src'));
    }

    public function testTheMvcPathsGoIntoTheFolderAndTheViewsStayAtTheRoot(): void
    {
        $this->assertSame(
            [
                'command'    => 'lib/Shop/Command',
                'controller' => 'lib/Shop/Controllers',
                'form'       => 'lib/Shop/Forms',
                'model'      => 'lib/Shop/Models',
                'module'     => 'lib/Shop/Modules',
                'provider'   => 'lib/Shop/Providers',
                'views'      => 'themes/default',
            ],
            Survey::paths($this->root, 'lib/Shop', Flavor::MVC)
        );
    }

    public function testTheOnlyThemeFolderIsTheViewsProposal(): void
    {
        // vokuro keeps its views in themes/vokuro.
        mkdir($this->root . '/themes/vokuro', 0o775, true);

        $this->assertSame('themes/vokuro', Survey::paths($this->root, 'src', Flavor::MVC)['views']);
    }

    public function testThePathsFollowTheNamespaceFolder(): void
    {
        mkdir($this->root . '/app');
        $this->writeComposerJson(['App\\' => 'app/']);

        $this->assertSame(
            [
                'action'     => 'app/Action',
                'command'    => 'app/Command',
                'middleware' => 'app/Middleware',
                'provider'   => 'app/Provider',
                'repository' => 'app/Repository',
                'responder'  => 'app/Responder',
            ],
            Survey::settings($this->root, self::FLAVORS)->paths
        );
    }

    public function testThePathsGoIntoTheFolder(): void
    {
        $this->assertSame('lib/Shop/Action', Survey::paths($this->root, 'lib/Shop', Flavor::ADR)['action']);
    }

    public function testTheSettingsOfAnMvcProjectLikeVokuro(): void
    {
        $this->writeComposerJson(['Vokuro\\' => 'src/']);
        mkdir($this->root . '/src/Controllers');
        mkdir($this->root . '/src/Providers');
        mkdir($this->root . '/themes/vokuro', 0o775, true);
        file_put_contents($this->root . '/src/Application.php', "<?php\n");

        $settings = Survey::settings($this->root, self::FLAVORS);

        $this->assertSame(Flavor::MVC, $settings->flavor);
        $this->assertSame(
            [
                'command'    => 'src/Command',
                'controller' => 'src/Controllers',
                'form'       => 'src/Forms',
                'model'      => 'src/Models',
                'module'     => 'src/Modules',
                'provider'   => 'src/Providers',
                'views'      => 'themes/vokuro',
            ],
            $settings->paths
        );
        $this->assertNull($settings->bootstrap);
    }

    public function testTheVokuroAdrLayoutIsAdr(): void
    {
        mkdir($this->root . '/src/Action');
        mkdir($this->root . '/src/Middleware');
        mkdir($this->root . '/src/Responder');

        $this->assertSame(Flavor::ADR, Survey::flavor($this->root, 'src', self::FLAVORS));
    }

    public function testTheVokuroLayoutIsMvc(): void
    {
        mkdir($this->root . '/src/Controllers');
        mkdir($this->root . '/src/Providers');
        mkdir($this->root . '/themes/vokuro', 0o775, true);

        $this->assertSame(Flavor::MVC, Survey::flavor($this->root, 'src', self::FLAVORS));
    }

    public function testTwoThemeFoldersGiveTheDefault(): void
    {
        mkdir($this->root . '/themes/one', 0o775, true);
        mkdir($this->root . '/themes/two');

        $this->assertSame('themes/default', Survey::paths($this->root, 'src', Flavor::MVC)['views']);
    }
}
