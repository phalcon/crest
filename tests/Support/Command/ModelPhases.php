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

namespace Crest\Tests\Support\Command;

use Crest\Command\OutcomeReport;
use Crest\Command\ProjectCommand;
use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Flavor\Flavor;
use Crest\Generator\Model\ModelNames;
use Crest\Generator\Model\ModelPlan;
use Crest\Generator\Model\ModelReader;
use Crest\Generator\Model\ModuleLocation;
use Crest\Project\Config;
use Crest\Stub\Outcome;
use Phalcon\Db\Adapter\AdapterInterface;

/**
 * The two phases of make:model for one table, as make:scaffold runs them:
 * the read phase of ModelReader and the write phase of ProjectCommand.
 */
final class ModelPhases extends ProjectCommand
{
    public function define(): Definition
    {
        return Definition::for('test:model-phases', 'Run the two phases of make:model for one table');
    }

    public function handle(Input $input, Output $output): int
    {
        return 0;
    }

    public function readTable(
        AdapterInterface $adapter,
        Config $config,
        ?ModuleLocation $module,
        ModelNames $names,
        string $table
    ): ModelPlan {
        return (new ModelReader($this->stub($config)))->readTable($adapter, $config, $module, $names, $table);
    }

    public function writeTable(
        Config $config,
        ModelPlan $plan,
        bool $force,
        Output $output,
        string $kept = OutcomeReport::REPLACE
    ): Outcome {
        return parent::writeTable($config, $plan, $force, $output, $kept);
    }

    protected function flavors(): array
    {
        return [Flavor::MVC];
    }
}
