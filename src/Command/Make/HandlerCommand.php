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

use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Flavor\Flavor;
use Crest\Generator\MicroHandler\MicroHandlerName;

use function sprintf;

/**
 * Generates a handler of a Phalcon Micro application (#17), with an index()
 * that returns JSON.
 *
 * Then crest prints the collection that mounts the handler in routes() of
 * the front, with the prefix from the name (MicroHandlerName). The project
 * has no views, so the guidance is the stub
 * fragment-guidance-handler-no-views.
 *
 * handle() builds the values itself, and does not use replacements(): the
 * checks of the name in MicroHandlerName need the name as the user typed it.
 */
final class HandlerCommand extends NamedArtifactCommand
{
    public function handle(Input $input, Output $output): int
    {
        $config    = $this->config($input);
        $name      = $input->argumentString('name');
        $placement = $this->placement($config, $name, $this->key(), $this->suffix());
        $values    = [
            'class'     => $placement->class,
            'namespace' => $placement->namespace,
            'prefix'    => MicroHandlerName::prefix($name, $placement->class),
        ];

        $this->writer($config)->render($placement->file, $this->key(), $values, true === $input->option('force'));

        $output->success(sprintf('Created %s', $placement->file));

        $this->guidance($config, $output, $values, 'no-views');

        return 0;
    }

    protected function description(): string
    {
        return 'Create a handler';
    }

    protected function example(): string
    {
        return 'Users';
    }

    protected function flavors(): array
    {
        return [Flavor::MICRO];
    }

    protected function help(): string
    {
        return 'Creates a handler of a Phalcon Micro application with an index() that returns JSON. Then crest '
            . 'prints the collection that mounts it in routes() of the front. The prefix of the routes comes from '
            . 'the name: UserProfiles gives UserProfilesHandler on /user-profiles.';
    }

    protected function key(): string
    {
        return 'handler';
    }

    protected function suffix(): string
    {
        return MicroHandlerName::SUFFIX;
    }
}
