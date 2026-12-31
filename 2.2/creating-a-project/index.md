---
title: "Creating a Project"
description: "How crest new writes an MVC, an ADR, a CLI or a Micro project, its options, composer create-project, and the setup script for a host with docker only."
version: "2.2"
---

> Documentation Index
> Fetch the complete documentation index at: https://crest.phalcon.io/llms.txt
> Use this file to discover all available pages before exploring further.

# Creating a Project

`crest new` creates a project. It writes an MVC, an ADR, a CLI or a Micro project that runs:

```bash
crest new my-app
crest new my-app --flavor=adr
crest new my-app --flavor=cli
crest new my-app --flavor=micro
```

An MVC project has `public/index.php` (the web entry point) and the front controller `src/AppFront.php`. It also has `crest.php`, `composer.json`, the docker files, and `src/Controllers/IndexController.php`, which answers `GET /`. For more, see [The MVC project](#the-mvc-project). An ADR project has the same entry point, front controller and files, and `src/Action/Get.php`, which answers `GET /`. A CLI project has no web entry point: it has `cli.php`, the entry point of the command line, the same front controller and files, and `src/Tasks/MainTask.php`, the task that runs by default. For more, see [The CLI project](#the-cli-project). A Micro project has the web entry point, the same front controller and files, and `src/Handlers/IndexHandler.php`, which answers `GET /`. For more, see [The Micro project](#the-micro-project).

`new` takes the options in [`new`](https://crest.phalcon.io/2.2/commands#new) of the Command reference. The view engine (`--template-engine`) renders the views of an MVC project: with `phtml`, the default, the views are PHP templates in `.phtml` files, and with `volt`, they are Volt templates in `.volt` files (see [Volt](#volt)). With `none`, the project has no views (see [The MVC project](#the-mvc-project)). A Micro project has no views yet: it takes only `none`, and `new` stops before it writes a file when you give `phtml` or `volt`. `--camel-case` and `--get-set` change the models that `make:model` writes from the database tables (see [Generating models](https://crest.phalcon.io/2.2/models)). They set the `models` key of `crest.php` (see [Configuration](https://crest.phalcon.io/2.2/configuration), [Names](https://crest.phalcon.io/2.2/models#names) and [Getters and setters](https://crest.phalcon.io/2.2/models#getters-and-setters)). `--database` gives the project a database (see [The database](#the-database)).

In a terminal, `new` asks for each value that no option gives:

- the flavor
- the view engine, for MVC
- the namespace
- the PHP version
- the Phalcon version
- the runtime (`host` or `docker`)
- the service, for `docker`
- the database

For an MVC, a CLI or a Micro project with a database, `new` asks two more questions. First, it asks if the property names of the models are in camelCase. Then it asks if the properties are protected, with a getter and a setter.

An empty answer takes the default. `--no-interaction` (see [Global options](https://crest.phalcon.io/2.2/commands#global-options)), or a run without a terminal (CI, a pipe), asks nothing and takes the defaults. The options still give their values, for example in CI.

The project goes into the folder `<name>` in the working directory, or in `--directory` if you give one (see [Global options](https://crest.phalcon.io/2.2/commands#global-options)). By default, `new` runs nothing: no composer, no docker, no network. It writes the files and prints the next steps. For an MVC project with no database, [Quick start](https://crest.phalcon.io/2.2/quick-start) shows the output.

To make `new` run commands, see [Commands after `new`](#commands-after-new). To change the files that `new` writes, see [Project stubs](https://crest.phalcon.io/2.2/stubs#project-stubs).

## The MVC project

`crest new my-app --flavor=mvc` writes the layout of the Phalcon sample applications ([vokuro][vokuro], [invo][invo]). The table below uses these Phalcon terms:

- The DI (dependency injection) container of the application holds its services: the objects that the application uses. These are not the docker container and the docker compose service of [The runtime](https://crest.phalcon.io/2.2/how-crest-works#the-runtime).
- `FactoryDefault` is the Phalcon DI container with the default services.
- A provider is a class that registers services in the DI container.
- `Phalcon\Mvc\Application` handles each request.
- The dispatcher loads the controller of a URL and calls it.

| Path | Contents |
|---|---|
| `public/index.php` | the web entry point, as in an ADR project |
| `src/AppFront.php` | the front controller: `FactoryDefault`, the providers and `Phalcon\Mvc\Application` |
| `src/Providers/` | `DispatcherProvider` (the default namespace of the controllers), `UrlProvider` (the base URI of the links and the redirects) and `ViewProvider` (the views folder and the phtml engine, or Volt: see [Volt](#volt)) |
| `src/Controllers/` | `IndexController`, which answers `GET /` |
| `src/Controllers/Base/` | `CrestControllerBase`, the base that Crest owns (see [Generated bases](https://crest.phalcon.io/2.2/controllers#generated-bases)) |
| `themes/default/` | the layout `index.phtml` and the view `index/index.phtml` |

`crest.php` has `'flavor' => 'mvc'` and the paths (the folders that Crest writes into) `command`, `controller`, [`form`](https://crest.phalcon.io/2.2/scaffolds#the-form), `model`, [`module`](https://crest.phalcon.io/2.2/modules), `provider` and `views` (see [Configuration](https://crest.phalcon.io/2.2/configuration)). To add a service, run `crest make:provider Mailer`. It writes `src/Providers/MailerProvider.php`, a provider that implements `Phalcon\Di\ServiceProviderInterface`. It also prints the line to add to `AppFront::providers()`, the list of the providers of the front controller.

With `--template-engine=none`, the project has no views, for example an application that only returns JSON. `new` writes no `ViewProvider`, no layout and no view, and `crest.php` has `'views' => false`. The front controller calls `useImplicitView(false)`: without it, `Phalcon\Mvc\Application` needs a `view` service for each request. `IndexController` returns its response, `{"status":"ok"}`. In this project, `make:scaffold` stops, because it writes views. `make:module` writes no `views` folder, and `make:controller` names no view.

A URL with no controller stops in the dispatcher ("handler class cannot be loaded"). With `display_errors` off, PHP answers 500. With `display_errors` on, PHP shows the error in the page, with status 200. Add a not-found page if your project needs one. For example, use a dispatcher listener (a class that gets the events of the dispatcher), such as the `NotFoundPlugin` of [invo][invo].

## Volt

With `--template-engine=volt`, the views are Volt templates:

```bash
crest new my-app --template-engine=volt
```

The project then changes in these files:

| Path | Contents |
|---|---|
| `src/Providers/ViewProvider.php` | the views folder, and the Volt engine for `.volt` files. Volt writes the compiled views into `var/cache/volt/` |
| `themes/default/` | the layout `index.volt` and the view `index/index.volt` |
| `var/cache/volt/.gitignore` | keeps the compiled views out of git, and keeps the folder |
| `crest.php` | `'templateEngine' => 'volt'` (see [Configuration](https://crest.phalcon.io/2.2/configuration)) |

`make:scaffold` then writes Volt views (see [Generating scaffolds](https://crest.phalcon.io/2.2/scaffolds)).

## The CLI project

`crest new my-tool --flavor=cli` writes a Phalcon CLI application: tasks that run from the command line, with no web server. The table below uses these Phalcon terms:

- `Phalcon\Di\FactoryDefault\Cli` is the Phalcon DI container with the default services of a CLI application.
- `Phalcon\Cli\Console` handles each command line.
- The dispatcher loads the task of a command line and calls its action.

| Path | Contents |
|---|---|
| `cli.php` | the entry point: it runs the task and the action that the command line names |
| `src/AppFront.php` | the front controller: `FactoryDefault\Cli`, the providers and `Phalcon\Cli\Console` |
| `src/Providers/` | `DispatcherProvider` (the default namespace of the tasks) |
| `src/Tasks/` | `MainTask`, which runs when the command line names no task. It prints `The task main ran.` |

The project has no `public/` folder, no router script and no port. The docker service of the project runs no web server: it stays up, so that `docker compose exec` can run a task. `crest serve` stops in a CLI project (see [Running a Project](https://crest.phalcon.io/2.2/running)).

`crest.php` has `'flavor' => 'cli'` and the paths `command`, `model`, `provider` and `task` (see [Configuration](https://crest.phalcon.io/2.2/configuration)). To add a task, run `crest make:task Cleanup` (see [Generating Tasks](https://crest.phalcon.io/2.2/tasks)). To add a service, run `crest make:provider Mailer`, as in an MVC project. A CLI project can have models (see [Generating Models](https://crest.phalcon.io/2.2/models)) and a database (see [The database](#the-database)).

The output of `new` gives the commands that run the main task:

```text
Created my-tool/

Nothing runs it yet. With docker:

    cd my-tool
    ./crest up
    ./crest install
    docker compose exec app php cli.php main

Or with PHP and composer on the host:

    cd my-tool
    composer install
    php cli.php main

Then the task main runs from src/Tasks/MainTask.php
```

## The Micro project

`crest new my-api --flavor=micro` writes a Phalcon Micro application: handler classes that answer the routes, with no dispatcher. The table below uses these Phalcon terms:

- `Phalcon\Mvc\Micro` handles each request. It finds the route of the request and calls the handler of that route.
- A handler is a class with a method for each route. It extends `Phalcon\Di\Injectable`, so it gets its services from the default DI container, for example `$this->response`.
- A collection (`Phalcon\Mvc\Micro\Collection`) mounts the methods of one handler on their routes. The collection is lazy: Micro makes the handler at the first request to one of its routes.

| Path | Contents |
|---|---|
| `public/index.php` | the web entry point, as in an MVC project |
| `src/AppFront.php` | the front: `FactoryDefault`, the providers, the routes, the middleware and `Phalcon\Mvc\Micro` |
| `src/Providers/` | `UrlProvider` (the base URI of the links and the redirects) |
| `src/Handlers/` | `IndexHandler`, which answers `GET /` with `{"status":"ok"}` |

A Micro project has no views yet, and no controllers. A URI with no route gets the status 404 and `{"status":"not found"}` from the not-found handler of the front. For the front, see [The Micro front](https://crest.phalcon.io/2.2/booting#the-micro-front).

`crest.php` has `'flavor' => 'micro'`, the paths `handler`, `middleware`, `model` and `provider`, and `'views' => false` (see [Configuration](https://crest.phalcon.io/2.2/configuration)). To add a handler, run `crest make:handler Users` (see [Generating Handlers](https://crest.phalcon.io/2.2/handlers)). To add a service, run `crest make:provider Mailer`, as in an MVC project. A Micro project can have models (see [Generating Models](https://crest.phalcon.io/2.2/models)) and a database (see [The database](#the-database)).

The output of `new` is the output of an MVC project, with the handler that answers `GET /`:

```text
Created my-api/

Nothing runs it yet. With docker:

    cd my-api
    ./crest up
    ./crest install

Or with PHP and composer on the host:

    cd my-api
    composer install
    crest serve

Then GET / answers from src/Handlers/IndexHandler.php
```

## The database

`--database` gives the project a database, in each flavor:

```bash
crest new my-app --flavor=mvc --database=mysql
```

| Choice | The service in `docker-compose.yml` | The PHP extension |
|---|---|---|
| `none` | none; the default | none |
| `mariadb` | `database`, with the image `mariadb:11.4` | `pdo_mysql` |
| `mysql` | `database`, with the image `mysql:8.4` | `pdo_mysql` |
| `pgsql` | `database`, with the image `postgres:18` | `pdo_pgsql` |
| `sqlite` | none: the database is the file `storage/database.sqlite` | `pdo_sqlite`, which the `php` image has |

With a database, `new` also writes:

- `DbProvider.php` in the provider folder (`src/Providers` for MVC, CLI and Micro, `src/Provider` for ADR). `DbProvider` registers the `db` service: the connection to the database (see [The MVC project](#the-mvc-project) for services). In an MVC, a CLI or a Micro project, `db` is a `Phalcon\Db` adapter, which the models use. In an ADR project, `db` is a `Phalcon\DataMapper\Pdo\Connection`, which the repositories use (see [Generating repositories](https://crest.phalcon.io/2.2/repositories)). The MVC, CLI and Micro front controllers add `DbProvider` in `providers()`. The ADR front controller gets an override of `registerProviders()`, the method that registers the services. The override calls `DbProvider`.
- The connection values at the end of `.env`:

  ```text
  DB_HOST=database
  DB_PORT=3306
  DB_NAME=my_app
  DB_USERNAME=my_app
  DB_PASSWORD=secret
  DB_PUBLISHED_PORT=3306
  ```

  `DB_NAME` is the project name, with `_` in place of `-`, cut to 64 characters. `DB_USERNAME` is the same name, cut to 32 characters. For `sqlite`, `.env` has only `DB_NAME=storage/database.sqlite`, relative to the project root.
- For `mariadb`, `mysql` and `pgsql`: the service `database` in `docker-compose.yml`, with a named volume for its data and a health check. The app service starts when the database accepts connections. Thus `crest make:model` works right after `crest up` and `crest install`. The database listens on the host only at `127.0.0.1`, on the port `DB_PUBLISHED_PORT`: other computers cannot connect to it.
- For `mariadb`, `mysql` and `pgsql`: the PDO extension in `resources/docker/Dockerfile`.
- For `sqlite`: the empty file `storage/database.sqlite` (an empty file is a valid SQLite database), `storage/.gitkeep`, and `/storage/database.sqlite` in `.gitignore`. `--force` does not replace a database file that exists: git ignores the file, so nothing can restore its data.

docker compose gives the values of `.env` to the app container. PHP on the host does not read `.env`. There, `DbProvider` uses its defaults: `127.0.0.1` and the published port. `DbProvider` reads each value from `getenv()`, then from `$_ENV`, then takes the default.

A loader such as phpdotenv (a PHP library that loads `.env`) also reads `.env` on the host. There, `DB_HOST=database` is not a known host. Then give PHP on the host `DB_HOST=127.0.0.1` and `DB_PORT` (the published port) in its environment: `getenv()` wins over `$_ENV`.

To run the project with PHP on the host, start only the database, and install the PDO extension on the host:

```bash
docker compose up -d database
```

If the port is in use on the host, change `DB_PUBLISHED_PORT` in `.env`. Then PHP on the host needs `DB_PORT` with the same value in its environment. The MySQL and MariaDB images do not accept the user `root`. Thus a project with the name `root` needs another `DB_USERNAME`.

The `db` service is shared. It connects when the project uses it for the first time, for example at the first query of a model. Thus the project answers `GET /`, and a CLI project runs a task that does not use `db`, when the database does not run. A wrong value gives the connection error at the first use of `db`.

With `mysql`, `mariadb` or `pgsql`, the app service cannot have the name `database`:

```text
crest: the service 'database' is the name of the database service; choose another service name
```

In an ADR project with a database, the front controller already has `registerProviders()`. For a new provider, `crest make:provider` prints only the `provide()` line to add to it. `provide()` is the method of a provider that registers its services. Crest reads the front controller from the `bootstrap` key of `crest.php`. When it cannot load that class, it prints the whole override.

To change the service or the `.env` lines of the database, for example the image, see [Project stubs](https://crest.phalcon.io/2.2/stubs#project-stubs).

To add a database to a project that exists, see [Adding a database](https://crest.phalcon.io/2.2/database).

## Commands after `new`

`new` can run commands after it writes the files, for example `crest up` and `crest install`. The `new` key of `crest.php` lists these commands. The key and the examples in this section are the same in each flavor. `new` writes `crest.php` from the `project-config` stub (see [Stubs](https://crest.phalcon.io/2.2/how-crest-works#stubs)). Thus publish the `project-config` stub in the folder that the projects go into (see [Project stubs](https://crest.phalcon.io/2.2/stubs#project-stubs)):

```bash
crest stub:publish project-config
```

Then add the key `new` to the copy. Each entry of the key is one command, as a list of words:

```php
'new' => [
    ['crest', 'up'],
    ['crest', 'install'],
],
```

With the host runtime, use `['composer', 'install']` instead. With the docker runtime, composer runs in the container. This is because the host often has no Phalcon, or an older PHP, and then `composer install` on the host stops.

There is no shell: pipes, `&&` and variables do not work. When the first word is `crest`, the Crest that runs `new` also runs the command. Use `crest`, not `./crest`. This is because Crest looks for a relative path from the folder where you type the command, not from the project.

`new` runs the commands in order, in the project folder. It prints `Running: <command>` before each one. At the end, it prints `Ran 2 commands from the 'new' key of crest.php`.

The first command that fails stops the list, and `new` returns its exit status:

```text
crest: 'composer install' failed with exit status 2; the files in my-app/ stay
```

A program that is not in the `PATH` also stops the list, with exit status 1:

```text
crest: 'composer' was not found; install it or add it to the PATH
```

`new` reads the key from the `crest.php` that it writes. Thus it checks the key after it writes the files. If the key is not a list of commands, or if PHP cannot parse the file, `new` stops before the first command. The files stay. The error names the published stub that `new` used. Change the stub, not the `crest.php` of the project. Then run `new` again with `--force`:

```text
crest: my-app/crest.php: 'new' entry 2 in crest.php must be a list of strings, e.g. ['crest', 'up']; the files in my-app/ stay; fix /path/to/resources/stubs/shared/project-config.stub and run new again with --force
```

`new` also checks that the written `crest.php` has the flavor of the project. Keep `'flavor' => '{{ flavor }}'` in a published `project-config`. A copy with a fixed flavor stops `new` in the same way, before the first command.

The key stays in the `crest.php` of the project. No other command reads it. `config:show` shows the configuration of the project, but not this key (see [Command reference](https://crest.phalcon.io/2.2/commands)). `init` uses the same stub: it writes the key, but runs nothing (see [Adding Crest to an existing project](https://crest.phalcon.io/2.2/existing-project)).

## With composer create-project

With PHP and composer on the host, `composer create-project` creates a project with no global Crest. There is one package for each of the MVC, ADR and CLI flavors. There is no package for the Micro flavor: use `crest new --flavor=micro`.

```bash
composer create-project phalcon/crest-skeleton-mvc my-app
composer create-project phalcon/crest-skeleton-adr my-app
composer create-project phalcon/crest-skeleton-cli my-app
```

Each Crest release from 1.0.2 makes the MVC and ADR packages, and each release from 2.1.0 also makes the CLI package. A package is the project that the `new` of that release writes with these options (see [`new`](https://crest.phalcon.io/2.2/commands#new)):

```bash
crest new my-app --flavor=mvc --phalcon=v6 --php=8.2 --no-interaction
```

The ADR and CLI packages use `--flavor=adr` and `--flavor=cli`. For another project, for example with Phalcon v5, a database or Volt, use `crest new` with its options.

`create-project` installs the dependencies with the PHP of the host. Thus the host needs PHP 8.2 or later, with the extensions `ctype`, `fileinfo`, `mbstring`, `pdo`, `tokenizer` and `xml`. Then the script of the package, `crest-skeleton.php`, sets the values of the new project:

- the project name: the name of the folder (`my-app`), in each file where `new` writes the name
- `ARG PHP_VERSION` in `resources/docker/Dockerfile`: the PHP version of the host, because that PHP installed `vendor/`
- `UID` and `GID` in `.env`: your user and group IDs, or `0` with rootless docker, as in [The setup script](#the-setup-script)
- the execute bit of the launcher `./crest`

The script also removes the keys of the package (`name`, `description`, `license` and `scripts`) from `composer.json`, because a project of `new` does not have them. Then it deletes itself and runs `composer update --lock --no-install --ignore-platform-reqs`. This command makes `composer.lock` match the changed `composer.json`. It installs and removes no package, and it keeps the versions. Thus `--no-dev` and `--ignore-platform-reqs` of your `create-project` stay in effect.

Then start the project:

```bash
cd my-app
./crest up
```

`create-project` installed `vendor/`, so `./crest install` is not necessary. In an MVC or an ADR project, `GET /` answers on http://localhost:8080/. A CLI project has no web server: run a task in its container (see [A CLI project](https://crest.phalcon.io/2.2/running#a-cli-project)). `./crest up` needs docker with the `compose` and `buildx` plugins (see [Requirements](https://crest.phalcon.io/2.2/installation#requirements)).

With `--no-install`, composer installs nothing and writes no `composer.lock`. The script sets the values and does not run the lock command. Then run `./crest up` and `./crest install`.

With `--no-scripts`, the script does not run, and the project keeps the values of the package, for example the name `crest-skeleton-mvc`. Then run the script in the project folder:

```bash
php crest-skeleton.php
```

When composer does not start the script, the script does not run the lock command. It prints the command, and you run it:

```text
Run: composer update --lock --no-install --ignore-platform-reqs
```

The name of the folder must be a valid project name, as for `new`: letters, digits, `-` and `_`, with a letter or a digit first. Else the script stops, and `create-project` fails:

```text
crest-skeleton.php: 'my.app' is not a valid project name: use letters, digits, '-' and '_', with a letter or digit first; rename the folder, then run 'php crest-skeleton.php' in it
```

The project then keeps the values of the package, and `vendor/` stays. Rename the folder, run `php crest-skeleton.php` in it, and then run the command that it prints.

If the lock command fails, the project already has its values. Run the command in the project folder:

```text
crest-skeleton.php: 'composer update --lock --no-install --ignore-platform-reqs' failed; run it in my-app
```

## The setup script

The `crest-setup` script of [With Docker only](https://crest.phalcon.io/2.2/quick-start#with-docker-only) runs `crest new <name>` in a one-off `composer:2` container. Each option after the name goes to `new` (see the options in [Creating a project](https://crest.phalcon.io/2.2/creating-a-project)). The script and its examples are the same in each flavor, except the end. The `Next:` hint names a command for the flavor of the new project. For a CLI project, the script prints no URL: it prints `crest: <name> is ready; run a task with php cli.php main in its container`, and the hint is `./crest make:task Cleanup`. `--flavor` goes to `new` as each other option. For example, for a project with Phalcon v6:

```bash
curl -fsSL https://phalcon.io/crest-setup | sh -s -- my-app --phalcon v6
```

In the script, `new` asks no questions: the options give the values, else the defaults apply. The project goes into the folder `<name>` in the working directory. The script stops with an error when you give `--directory`, and when the working directory is a system folder such as `/usr`. The `--help` option of the script shows the options of `new`.

The working directory has the same path in the container. Thus the errors of `new` show host paths (see [The launcher](https://crest.phalcon.io/2.2/how-crest-works#the-launcher)). The script writes your user and group IDs into the project `.env`. Then it runs `./crest up` and `./crest install` (see [With Docker](https://crest.phalcon.io/2.2/quick-start#with-docker)).

If `./crest up` or `./crest install` fails, for example because the port is in use, the project stays. The script prints the commands to run after you fix the problem.

With rootless docker, the script writes `UID=0` and `GID=0` into `.env` (see [The launcher](https://crest.phalcon.io/2.2/how-crest-works#the-launcher)). It also does not change the owner of the project files (no `chown`).

The script runs on your host. To read it before it runs:

```bash
curl -fsSL https://phalcon.io/crest-setup -o crest-setup.sh
less crest-setup.sh
sh crest-setup.sh my-app
```

`https://phalcon.io/crest-setup` points to the script of the newest release, `https://github.com/phalcon/crest/releases/latest/download/setup.sh`. The script of one release is `https://github.com/phalcon/crest/releases/download/<tag>/setup.sh`, for example with the tag `v1.0.0`. Each script installs the Crest version of its release.

Do not add a `new` key to a published `project-config` stub for the setup command (see [Commands after `new`](#commands-after-new)). The script runs `new` in a container without docker, so `crest up` fails there. The script runs `./crest up` and `./crest install` itself.

[invo]: https://github.com/phalcon/invo
[vokuro]: https://github.com/phalcon/vokuro

Source: https://crest.phalcon.io/2.2/creating-a-project/index.mdx
