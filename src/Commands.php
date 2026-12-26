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

namespace Crest;

use Crest\Command\AboutCommand;
use Crest\Command\Config\ShowCommand as ConfigShowCommand;
use Crest\Command\Container\ListCommand as ContainerListCommand;
use Crest\Command\DownCommand;
use Crest\Command\Event\ListCommand as EventListCommand;
use Crest\Command\GuideCommand;
use Crest\Command\InitCommand;
use Crest\Command\InstallCommand;
use Crest\Command\ListCommand;
use Crest\Command\Make\ActionCommand;
use Crest\Command\Make\CommandCommand;
use Crest\Command\Make\ControllerCommand;
use Crest\Command\Make\DatabaseCommand;
use Crest\Command\Make\HandlerCommand;
use Crest\Command\Make\MiddlewareCommand;
use Crest\Command\Make\ModelCommand;
use Crest\Command\Make\ModuleCommand;
use Crest\Command\Make\ProviderCommand;
use Crest\Command\Make\RepositoryCommand;
use Crest\Command\Make\ResponderCommand;
use Crest\Command\Make\ScaffoldCommand;
use Crest\Command\Make\TaskCommand;
use Crest\Command\NewCommand;
use Crest\Command\Route\ListCommand as RouteListCommand;
use Crest\Command\ServeCommand;
use Crest\Command\Stub\PublishCommand as StubPublishCommand;
use Crest\Command\UpCommand;
use Crest\Console\Registry;
use Crest\Identity\Tool;

/**
 * Crest's command set. The console core is deliberately anonymous; this class
 * and Crest\Identity make it crest.
 */
final class Commands
{
    /**
     * Command-name prefix => the package that provides those commands. When
     * the package is not installed, the error for such a command names it.
     * Strings only, so nothing breaks when a package changes its classes.
     */
    private const PROVIDERS = ['migration:' => 'phalcon/migrations'];

    /**
     * Crest's own commands, with no discovery: no command of a package. The
     * Command reference of the guide documents these. `list` runs when the
     * user names no command, so `crest` and `crest list` are the same listing.
     */
    public static function own(): Registry
    {
        return (new Registry())
            ->add('about', AboutCommand::class, 'info', 'i')
            ->add('config:show', ConfigShowCommand::class)
            ->add('container:list', ContainerListCommand::class)
            ->add('down', DownCommand::class)
            ->add('event:list', EventListCommand::class)
            ->add('guide', GuideCommand::class)
            ->add('init', InitCommand::class)
            ->add('install', InstallCommand::class)
            ->add('list', ListCommand::class, 'commands', 'enumerate')
            ->add('make:action', ActionCommand::class)
            ->add('make:command', CommandCommand::class)
            ->add('make:controller', ControllerCommand::class)
            ->add('make:database', DatabaseCommand::class)
            ->add('make:handler', HandlerCommand::class)
            ->add('make:middleware', MiddlewareCommand::class)
            ->add('make:model', ModelCommand::class)
            ->add('make:module', ModuleCommand::class)
            ->add('make:provider', ProviderCommand::class)
            ->add('make:repository', RepositoryCommand::class)
            ->add('make:responder', ResponderCommand::class)
            ->add('make:scaffold', ScaffoldCommand::class)
            ->add('make:task', TaskCommand::class)
            ->add('new', NewCommand::class)
            ->add('route:list', RouteListCommand::class)
            ->add('serve', ServeCommand::class, 'server')
            ->add('stub:publish', StubPublishCommand::class)
            ->add('up', UpCommand::class)
            ->withDefault('list');
    }

    /**
     * The registry the binary runs on: crest's own commands, plus anything
     * installed packages contribute through `extra.crest.commands`.
     */
    public static function registry(): Registry
    {
        return self::own()
            ->withDiscovery(Tool::KEY)
            ->withProviders(self::PROVIDERS);
    }
}
