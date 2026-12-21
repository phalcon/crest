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

namespace Crest\Command\Container;

use Crest\Command\Exceptions\NotAPhalconContainer;
use Crest\Command\Exceptions\ServicesNotListable;
use Crest\Command\ProjectCommand;
use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Flavor\Flavor;
use Crest\Project\Bootstrap;
use Phalcon\Contracts\Container\Service\Collection;
use Phalcon\Contracts\Container\Service\Enumerable;

use function get_class;
use function sort;

/**
 * The services registered in the project's container.
 *
 * Names come from the container; everything else is looked up per name, which
 * is all the container exposes and all this needs.
 */
final class ListCommand extends ProjectCommand
{
    public function define(): Definition
    {
        return Definition::for('container:list', 'List the services registered in the container')
            ->help(
                'Lists the services that the application registers in its container. This command boots the project: '
                . 'it starts the front controller that the bootstrap key of crest.php names.'
            )
            ->example('container:list');
    }

    public function handle(Input $input, Output $output): int
    {
        $container = $this->container(Bootstrap::container($this->config($input)));

        $names = $container->getServiceNames();
        sort($names);

        if ([] === $names) {
            $output->line('no services registered');

            return 0;
        }

        $rows = [];
        foreach ($names as $name) {
            $rows[] = [
                $name,
                $this->concrete($container, $name),
                true === $container->hasInstance($name) ? 'yes' : 'no',
            ];
        }

        $output->table(['SERVICE', 'CLASS', 'RESOLVED'], $rows);

        return 0;
    }

    protected function flavors(): array
    {
        // It reads Phalcon\Container. An MVC project uses DI.
        return [Flavor::ADR];
    }

    /**
     * What the service builds, when the definition names a class.
     */
    private function concrete(Collection $container, string $name): string
    {
        $definition = $container->getDefinition($name);

        // A service built by a factory has no class to report, which is
        // information rather than a gap.
        return true === $definition->hasClass() ? $definition->getClass() : 'factory';
    }

    /**
     * @throws NotAPhalconContainer when the bootstrap returned something that
     *                              is not a container
     * @throws ServicesNotListable  when the container cannot report what it
     *                              holds
     */
    private function container(object $container): Collection & Enumerable
    {
        if (false === $container instanceof Collection) {
            throw new NotAPhalconContainer(get_class($container));
        }

        // Two contracts because the command needs both halves: Collection for
        // the per-name lookups, Enumerable for the names themselves. Enumeration
        // is an optional capability, so a container can satisfy Collection and
        // still be unable to say what it holds.
        if (false === $container instanceof Enumerable) {
            throw new ServicesNotListable(get_class($container));
        }

        return $container;
    }
}
