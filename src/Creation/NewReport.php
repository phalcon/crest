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

namespace Crest\Creation;

use Crest\Console\Output;
use Crest\Contracts\Creation\Skeleton;
use Crest\Contracts\Flavor\ServesHttp;
use Crest\Flavor\Flavors;
use Crest\Project\Layout;

use function sprintf;

/**
 * What `crest new` prints after it writes the project.
 */
final class NewReport
{
    /**
     * The folder of the project, as the user gave it.
     */
    public static function created(Output $output, string $shown): void
    {
        $output->success(sprintf('Created %s/', $shown));
        $output->line();
    }

    /**
     * Both ways to run the project, always. The generated files are the same
     * on every host. Only this text names the two ways, so nothing here
     * examines the environment. A web flavor (ServesHttp) runs with `serve`;
     * a CLI project runs its main task in the compose service, or on the
     * host (#12). The lines of the database come last.
     */
    public static function next(
        Output $output,
        string $shown,
        Skeleton $skeleton,
        DatabaseChoice $database,
        string $service
    ): void {
        // Quoted when the path has a space, so that the line works when pasted.
        $cd  = '    cd ' . PostCreateSteps::quote($shown);
        $web = Flavors::of($skeleton->flavor()) instanceof ServesHttp;
        $run = 'php ' . Layout::CLI_SCRIPT . ' main';

        $output->line('Nothing runs it yet. With docker:');
        $output->line();
        $output->line($cd);
        $output->line('    ./crest up');
        $output->line('    ./crest install');

        if (false === $web) {
            $output->line(sprintf('    docker compose exec %s %s', $service, $run));
        }

        $output->line();
        $output->line('Or with PHP and composer on the host:');
        $output->line();
        $output->line($cd);
        $output->line('    composer install');
        $output->line(true === $web ? '    crest serve' : '    ' . $run);
        $output->line();
        $output->line(
            true === $web
                ? sprintf('Then GET / answers from %s', $skeleton->entry())
                : sprintf('Then the task main runs from %s', $skeleton->entry())
        );

        if (DatabaseChoice::NONE === $database) {
            return;
        }

        $output->line();

        if (true === $database->hasService()) {
            $output->line(
                sprintf(
                    "The database: %s, in the docker service '%s'. The values are in .env.",
                    $database->value,
                    DatabaseChoice::SERVICE
                )
            );
            $output->line('On the host, start it with: docker compose up -d ' . DatabaseChoice::SERVICE);
            $output->line(sprintf('PHP on the host also needs %s.', (new DatabaseFiles($database))->extension()));
        }

        if (DatabaseChoice::SQLITE === $database) {
            $output->line(sprintf('The database: sqlite, in %s.', DatabaseChoice::SQLITE_FILE));
        }

        $output->line(DatabaseGuidance::next($skeleton->flavor()));
    }
}
