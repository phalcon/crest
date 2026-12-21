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

namespace Crest\Tests\Unit\Generator\Scaffold;

use Crest\Generator\Model\ArtifactFolder;
use Crest\Generator\Model\ModuleLocation;
use Crest\Generator\Scaffold\FormElements;
use Crest\Generator\Scaffold\ScaffoldPlan;
use Crest\Project\Config;
use Crest\Project\ProjectSelector;
use Crest\Stub\Stub;
use Crest\Tests\Support\ScratchDirectory;
use Phalcon\Db\Column;
use PHPUnit\Framework\TestCase;

/**
 * The files of make:scaffold and the values of their stubs.
 */
final class ScaffoldPlanTest extends TestCase
{
    use ScratchDirectory;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('scaffold-plan');
        $this->writeComposerJson(['App\\' => 'src/']);
        $this->writeCrestPhp("['flavor' => 'mvc']");
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    public function testAnIntegerKeyIsACast(): void
    {
        $values = $this->plan(Config::PHTML)->values(
            new Column('id', ['type' => Column::TYPE_INTEGER, 'primary' => true]),
            'id',
            'Users',
            'App\\Models'
        );

        $this->assertSame('(int) $id', $values['keyValue']);
    }

    public function testATextKeyWithPhtmlIsRawUrlDecoded(): void
    {
        $values = $this->plan(Config::PHTML)->values(
            new Column('code', ['type' => Column::TYPE_VARCHAR, 'primary' => true]),
            'code',
            'Users',
            'App\\Models'
        );

        $this->assertSame('rawurldecode($id)', $values['keyValue']);
    }

    public function testATextKeyWithVoltIsUrlDecoded(): void
    {
        $values = $this->plan(Config::VOLT)->values(
            new Column('code', ['type' => Column::TYPE_VARCHAR, 'primary' => true]),
            'code',
            'Users',
            'App\\Models'
        );

        $this->assertSame('urldecode($id)', $values['keyValue']);
    }

    public function testAVoltProjectGetsVoltViews(): void
    {
        $views = $this->root . '/themes/default/users/';

        $this->assertSame(
            [
                $views . 'index.volt' => 'scaffold-volt-view-index',
                $views . 'new.volt'   => 'scaffold-volt-view-new',
                $views . 'edit.volt'  => 'scaffold-volt-view-edit',
            ],
            $this->plan(Config::VOLT)->views
        );
    }

    public function testTheFilesOfAModule(): void
    {
        $config = Config::discover(new ProjectSelector($this->root));
        $plan   = ScaffoldPlan::of(
            new ArtifactFolder($config, ModuleLocation::of($config, 'admin')),
            'users',
            'Users',
            Config::PHTML
        );
        $module = $this->root . '/src/Modules/Admin';

        $this->assertSame(
            'make:scaffold users --module=admin',
            $plan->formBaseValues(FormElements::of([], []))['command']
        );
        $this->assertSame($module . '/Forms/Base/UsersFormBase.php', $plan->formBase);
        $this->assertSame($module . '/Forms/UsersForm.php', $plan->form);
        $this->assertSame($module . '/Controllers/Base/CrestControllerBase.php', $plan->controllerBase);
        $this->assertSame($module . '/Controllers/UsersController.php', $plan->controller->file);
        $this->assertSame(
            [
                $module . '/views/users/index.phtml' => 'scaffold-view-index',
                $module . '/views/users/new.phtml'   => 'scaffold-view-new',
                $module . '/views/users/edit.phtml'  => 'scaffold-view-edit',
            ],
            $plan->views
        );
        $this->assertSame(Stub::FRAGMENT_PREFIX . 'guidance-scaffold-module', $plan->guidance);
        $this->assertSame(
            [
                'module'    => 'admin',
                'namespace' => 'App\\Modules\\Admin\\Controllers',
                'table'     => 'users',
                'url'       => 'admin/users',
            ],
            $plan->guidanceValues
        );
    }

    public function testTheValuesOfTheFormsAndTheControllers(): void
    {
        $plan = $this->plan(Config::PHTML);

        $this->assertSame(
            [
                'class'     => 'UsersFormBase',
                'command'   => 'make:scaffold users',
                'elements'  => '',
                'imports'   => '',
                'namespace' => 'App\\Forms\\Base',
            ],
            $plan->formBaseValues(
                FormElements::of(
                    [new Column('id', ['type' => Column::TYPE_INTEGER, 'primary' => true, 'autoIncrement' => true])],
                    ['id' => 'id']
                )
            )
        );
        $this->assertSame(
            [
                'base'          => 'UsersFormBase',
                'baseNamespace' => 'App\\Forms\\Base',
                'class'         => 'UsersForm',
                'namespace'     => 'App\\Forms',
            ],
            $plan->formValues
        );
        $this->assertSame(
            ['class' => 'CrestControllerBase', 'namespace' => 'App\\Controllers\\Base'],
            $plan->controllerBaseValues
        );
        $this->assertSame(
            [
                'base'           => 'CrestControllerBase',
                'baseNamespace'  => 'App\\Controllers\\Base',
                'class'          => 'UsersController',
                'form'           => 'UsersForm',
                'formNamespace'  => 'App\\Forms',
                'key'            => 'userId',
                'keyLabel'       => 'User id',
                'keyValue'       => '(int) $id',
                'model'          => 'Users',
                'modelNamespace' => 'App\\Models',
                'namespace'      => 'App\\Controllers',
                'route'          => 'users',
                'table'          => 'users',
                'url'            => 'users',
            ],
            $plan->values(
                new Column('user_id', ['type' => Column::TYPE_INTEGER, 'primary' => true]),
                'userId',
                'Users',
                'App\\Models'
            )
        );
        $this->assertSame(Stub::FRAGMENT_PREFIX . 'guidance-scaffold', $plan->guidance);
        $this->assertSame(
            ['module' => '', 'namespace' => 'App\\Controllers', 'table' => 'users', 'url' => 'users'],
            $plan->guidanceValues
        );
    }

    private function plan(string $engine): ScaffoldPlan
    {
        $config = Config::discover(new ProjectSelector($this->root));

        return ScaffoldPlan::of(new ArtifactFolder($config, null), 'users', 'Users', $engine);
    }
}
