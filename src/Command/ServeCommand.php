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

namespace Crest\Command;

use Crest\Command\Exceptions\AutoloaderNotFound;
use Crest\Command\Exceptions\RouterNotFound;
use Crest\Console\Command\Command;
use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Console\Parsing\Definition;
use Crest\Contracts\Process\Runner;
use Crest\Process\ShellRunner;
use Crest\Project\Config;
use Crest\Project\Layout;
use Crest\Project\Port;
use Crest\Project\Vendor;

use function is_file;

use const PHP_BINARY;

/**
 * Starts PHP's built-in web server for the project. It uses the router
 * script that `new` writes. The router and the document root come from
 * Layout, as do those in the CMD of the generated Dockerfile. Thus `serve`
 * and `up` run the same application.
 *
 * It extends the console Command, not ProjectCommand. It does not read
 * crest.php, it only finds it for the root, and it does not load the
 * project's vendor folder: the server runs the project in a child process,
 * where public/index.php loads the project autoloader. Thus a global crest
 * can run it.
 */
final class ServeCommand extends Command
{
    /**
     * Only this machine can connect. The container listens on 0.0.0.0. Not
     * localhost: on some hosts localhost gives ::1 first, and then PHP
     * listens on IPv6 only.
     */
    private const HOST = '127.0.0.1';

    private readonly Runner $runner;

    /**
     * The default lets the kernel's `new $class()` work. A test gives a fake
     * runner, and checks the exact argv without a server.
     */
    public function __construct(?Runner $runner = null)
    {
        $this->runner = $runner ?? new ShellRunner();
    }

    public function define(): Definition
    {
        return Definition::for('serve', "Start PHP's built-in web server for the project")
            ->option('port=s', 'Port, 1 to 65535. Default: APP_PORT, then 8080')
            ->help(
                'Starts the built-in web server of PHP for the project, with the router script .htrouter.php and the '
                . 'document root public. The port is --port, else APP_PORT from the environment, else APP_PORT in '
                . '.env, else 8080.'
                . "\n\n"
                . 'Press Ctrl+C to stop the server.'
            )
            ->example('serve')
            ->example('serve --port=9000');
    }

    /**
     * Checks the router, the autoloader and the port first. An error then
     * stops the command before PHP starts. PHP itself reports a port that is
     * in use and a missing public/ directory.
     */
    public function handle(Input $input, Output $output): int
    {
        $root   = $this->root($input);
        $router = $root . '/' . Layout::ROUTER;

        if (false === is_file($router)) {
            throw new RouterNotFound($router);
        }

        $autoloader = Vendor::path($root, Vendor::vendorDir($root, true)) . '/autoload.php';

        if (false === is_file($autoloader)) {
            throw new AutoloaderNotFound($autoloader);
        }

        $port = Port::of($input->optionStringOrNull('port'), $root);

        // The PHP that runs crest, not the first php on the PATH.
        return $this->runner->run(
            [PHP_BINARY, '-S', self::HOST . ':' . $port, '-t', Layout::DOCUMENT_ROOT, Layout::ROUTER],
            $root
        );
    }

    /**
     * The project root, by the root rule of all commands: the folder of the
     * --config file, or of the nearest crest.php above --directory or the
     * working directory. So serve works from a subdirectory.
     */
    private function root(Input $input): string
    {
        return Config::rootFor(
            $input->optionStringOrNull('directory'),
            $input->optionStringOrNull('config')
        );
    }
}
