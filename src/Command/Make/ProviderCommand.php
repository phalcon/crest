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

namespace Crest\Command\Make;

use Crest\Console\Output;
use Crest\Contracts\Flavor\RegistersProviders;
use Crest\Flavor\Flavor;
use Crest\Flavor\Flavors;
use Crest\Project\Bootstrap;
use Crest\Project\Config;

/**
 * Generates a service provider for the flavor's container.
 *
 * Under ADR that means Phalcon\Container and the Provider contract, whose
 * provide() takes a service Collection. Under MVC, CLI and Micro it means
 * Phalcon\Di and ServiceProviderInterface, whose register() takes the DI
 * container. Each flavor has its own contract and its own registration call,
 * so each flavor has its own stub and its own guidance.
 *
 * Like make:middleware, the generated class is inert until something calls it,
 * and crest does not edit the project's front controller. It prints the call
 * instead (the stub fragment-guidance-provider holds the text; make:database
 * uses the same file, with the arguments of DbProvider). For ADR, the
 * call includes the parent:: line - omitting that one is a silent failure that
 * takes the ADR services down with it.
 *
 * An ADR front controller that declares registerProviders() already has the
 * override, for example the front of `crest new --database`. A second one is
 * a fatal error, so the guidance prints only the line to add (#81).
 */
final class ProviderCommand extends NamedArtifactCommand
{
    protected function description(): string
    {
        return 'Create a service provider';
    }

    protected function example(): string
    {
        return 'Cache';
    }

    protected function flavors(): array
    {
        // A stub for each flavor: ADR registers with Phalcon\Container, MVC with DI.
        return [Flavor::ADR, Flavor::CLI, Flavor::MICRO, Flavor::MVC];
    }

    protected function guidance(Config $config, Output $output, array $values, string $variant = ''): void
    {
        // make:provider and make:database share the file of the guidance
        // (fragment-guidance-register). A provider has no arguments.
        $values += ['arguments' => ''];

        $bootstrap = $config->bootstrap();
        $front     = Flavors::of($config->flavor()) instanceof RegistersProviders && null !== $bootstrap
            ? Bootstrap::overriding($bootstrap)
            : null;

        if (null === $front) {
            parent::guidance($config, $output, $values, $variant);

            return;
        }

        parent::guidance($config, $output, $values + ['front' => $front], 'override');
    }

    protected function help(): string
    {
        return 'Creates a service provider class. Then crest prints the line that registers it in the front '
            . 'controller.';
    }

    protected function key(): string
    {
        return 'provider';
    }

    protected function suffix(): string
    {
        return 'Provider';
    }
}
