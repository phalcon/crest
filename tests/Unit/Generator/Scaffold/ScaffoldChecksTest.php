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

use Crest\Database\Exceptions\CompositePrimaryKey;
use Crest\Database\Exceptions\NoPrimaryKey;
use Crest\Generator\Scaffold\Exceptions\NoFormColumns;
use Crest\Generator\Scaffold\Exceptions\ProjectHasNoViews;
use Crest\Generator\Scaffold\Exceptions\PropertyGivesAModelMethod;
use Crest\Generator\Scaffold\Exceptions\TemplateEngineNotKnown;
use Crest\Generator\Scaffold\FormElements;
use Crest\Generator\Scaffold\ScaffoldChecks;
use Crest\Project\Config;
use Crest\Project\ProjectSelector;
use Crest\Tests\Support\ScratchDirectory;
use Phalcon\Db\Column;
use PHPUnit\Framework\TestCase;

/**
 * The checks of make:scaffold. Each stops the command before the first
 * write.
 */
final class ScaffoldChecksTest extends TestCase
{
    use ScratchDirectory;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('scaffold-checks');
        $this->writeComposerJson(['App\\' => 'src/']);
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    public function testACompositePrimaryKeyStops(): void
    {
        $this->expectException(CompositePrimaryKey::class);
        $this->expectExceptionMessage("table 'pairs' has a composite primary key; make:scaffold needs one column");

        ScaffoldChecks::primaryKey(
            [
                new Column('left_id', ['type' => Column::TYPE_INTEGER, 'primary' => true]),
                new Column('right_id', ['type' => Column::TYPE_INTEGER, 'primary' => true]),
            ],
            'pairs'
        );
    }

    public function testAnEngineInAnotherCaseIsTheSameEngine(): void
    {
        // Config gives the engine in lowercase.
        $this->writeCrestPhp("['flavor' => 'mvc', 'templateEngine' => 'Volt']");

        $this->assertSame('volt', ScaffoldChecks::engine($this->config()));
    }

    public function testAnEngineThatIsNotKnownStops(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc', 'templateEngine' => 'twig']");

        $this->expectException(TemplateEngineNotKnown::class);
        $this->expectExceptionMessage("unknown templateEngine 'twig' in crest.php; expected phtml or volt");

        ScaffoldChecks::engine($this->config());
    }

    public function testANumericColumnWithTheNameOfAModelAccessorStops(): void
    {
        // PHP makes a numeric column an integer key.
        $this->expectException(PropertyGivesAModelMethod::class);
        $this->expectExceptionMessage(
            "column '1' gives the property 'source', and Phalcon\\Mvc\\Model has a method with that name; "
            . 'give it another name with make:model sources --property=1=<name>'
        );

        ScaffoldChecks::accessors(['1' => 'source'], 'sources');
    }

    public function testAProjectWithNoViewsStops(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc', 'paths' => ['views' => false]]");

        $this->expectException(ProjectHasNoViews::class);

        ScaffoldChecks::views($this->config());
    }

    public function testAPropertyWithTheNameOfAModelAccessorStops(): void
    {
        $this->expectException(PropertyGivesAModelMethod::class);
        $this->expectExceptionMessage(
            "column 'origin' gives the property 'source', and Phalcon\\Mvc\\Model has a method with that name; "
            . 'give it another name with make:model sources --property=origin=<name>'
        );

        ScaffoldChecks::accessors(['name' => 'name', 'origin' => 'source'], 'sources');
    }

    public function testATableWithNoColumnsForAFormStops(): void
    {
        $this->expectException(NoFormColumns::class);
        $this->expectExceptionMessage("table 'sequences' has no columns for a form");

        ScaffoldChecks::formColumns(
            FormElements::of(
                [new Column('id', ['type' => Column::TYPE_INTEGER, 'primary' => true, 'autoIncrement' => true])],
                ['id' => 'id']
            ),
            'sequences'
        );
    }

    public function testATableWithNoPrimaryKeyStops(): void
    {
        $this->expectException(NoPrimaryKey::class);
        $this->expectExceptionMessage("table 'logs' has no primary key; make:scaffold needs one");

        ScaffoldChecks::primaryKey([new Column('message', ['type' => Column::TYPE_VARCHAR])], 'logs');
    }

    public function testTheEngineIsPhtmlOrVolt(): void
    {
        $this->writeCrestPhp("['flavor' => 'mvc']");

        $this->assertSame('phtml', ScaffoldChecks::engine($this->config()));

        $this->writeCrestPhp("['flavor' => 'mvc', 'templateEngine' => 'volt']");

        $this->assertSame('volt', ScaffoldChecks::engine($this->config()));
    }

    public function testThePrimaryKeyIsTheColumnOfTheKey(): void
    {
        $key = new Column('code', ['type' => Column::TYPE_VARCHAR, 'primary' => true]);

        $this->assertSame(
            $key,
            ScaffoldChecks::primaryKey([new Column('name', ['type' => Column::TYPE_VARCHAR]), $key], 'codes')
        );
    }

    private function config(): Config
    {
        return Config::discover(new ProjectSelector($this->root));
    }
}
