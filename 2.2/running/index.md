---
title: "Running a Project"
description: "Run a project with docker or with PHP on the host: the commands up, down, install and serve, and the tasks of a CLI project."
version: "2.2"
---

> Documentation Index
> Fetch the complete documentation index at: https://crest.phalcon.io/llms.txt
> Use this file to discover all available pages before exploring further.

# Running a Project

A project runs with docker, or with PHP on the host (see [Quick start](https://crest.phalcon.io/2.2/quick-start)). For the Crest that runs `up`, `down` and `install`, see [The global Crest and the project Crest](https://crest.phalcon.io/2.2/how-crest-works#the-global-crest-and-the-project-crest).

With docker, use `crest up`, `crest install` and `crest down` (see [The launcher](https://crest.phalcon.io/2.2/how-crest-works#the-launcher)). `crest down` stops and removes the containers. `up --build` rebuilds the image first, and `down --volumes` also removes the named volumes.

Without docker, `crest serve` starts PHP's built-in web server for an MVC, an ADR or a Micro project (see [With PHP on the host](https://crest.phalcon.io/2.2/quick-start#with-php-on-the-host)). `.htrouter.php` is the router script of PHP's built-in server. `serve` runs `php -S 127.0.0.1:8080 -t public .htrouter.php` in the project root. The router and the document root (`public`) are the same as in the container. A Micro project has the router, the document root and the docker files of an MVC project.

The port is `--port`, else `APP_PORT` from the environment, else `APP_PORT` in the project `.env`, else 8080. docker compose reads `APP_PORT` in the same order.

`serve` reads `.env` as docker compose does: the last `APP_PORT` line wins, and `export`, `APP_PORT: <port>`, quotes and `#` comments are allowed. `serve` does not expand `${...}`: a value with `${...}` stops `serve` with an error.

`serve` finds the project root from a subfolder. A global Crest passes `serve` to the Crest in `vendor/`, as it does the other project commands (see [The global Crest and the project Crest](https://crest.phalcon.io/2.2/how-crest-works#the-global-crest-and-the-project-crest)). `serve` stops before PHP starts if `.htrouter.php` or `<vendor-dir>/autoload.php` is missing. `vendor-dir` is a setting of composer (see [Configuration](https://crest.phalcon.io/2.2/configuration)).

The server uses the PHP that runs Crest. PHP options on the command line, for example `-d extension=phalcon.so`, do not reach the server. Put such settings in `php.ini`.

Press Ctrl+C to stop the server. If the server continues to run, for example after Crest stopped in a different way, stop its PHP process. The command is the same in the MVC, ADR and Micro flavors:

```bash
pkill -f -- '-S 127.0.0.1:8080'
```

Use your port if it is not 8080.

## A CLI project

A CLI project has no web server (see [The CLI project](https://crest.phalcon.io/2.2/creating-a-project#the-cli-project)). Thus `serve` stops, before PHP starts:

```text
crest: serve does not support the 'cli' flavor of this project: it has no web server; run a task with php cli.php main
```

With docker, `crest up` starts the service of the project, and `crest install` installs the dependencies, as in the other flavors. The service runs no web server: it stays up, so that `docker compose exec` can run a task:

```bash
docker compose exec app php cli.php main
```

Without docker, run `composer install`, then run the task with PHP on the host:

```bash
php cli.php main
```

For the tasks, their actions and their arguments, see [Generating Tasks](https://crest.phalcon.io/2.2/tasks).

Source: https://crest.phalcon.io/2.2/running/index.mdx
