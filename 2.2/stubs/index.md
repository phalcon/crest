---
title: "Custom Stubs"
description: "Change the templates that Crest fills in: copy a stub into your project with stub:publish."
version: "2.2"
---

> Documentation Index
> Fetch the complete documentation index at: https://crest.phalcon.io/llms.txt
> Use this file to discover all available pages before exploring further.

# Custom Stubs

A stub is a template that Crest fills in (see [Stubs](https://crest.phalcon.io/2.2/how-crest-works#stubs)). To change a stub, copy it into `resources/stubs/<flavor>/` in your project. Crest then uses your copy, not the packaged stub. A stub that all flavors use, for example `command.stub`, is in `resources/stubs/shared/`. The MVC stubs of models and providers are in the shared folder too, so that other flavors can use them: a publish puts them in `resources/stubs/shared/`. The same is true for the text that tells you how to register a provider or the database provider: one file, for two names (see below). The stubs of the database provider of MVC, CLI and Micro (`project-provider-db`, `project-provider-db-sqlite`) are in the shared folder too, so a copy that you publish changes MVC, CLI and Micro projects. The stub of the dispatcher (`project-provider-dispatcher`) is in the shared folder for MVC and CLI, and the stub of the url provider (`project-provider-url`) for MVC and Micro. ADR keeps its own stubs of providers and the database. A CLI project uses the shared stubs of models and providers. Its stubs of tasks, and its parts of the Docker files and of the README, are in `resources/stubs/cli/`. A Micro project uses the shared stubs of models and providers, and the web parts of the Docker files. Its handler, the guidance of `make:handler`, its front and its parts of the README are in `resources/stubs/micro/`. A copy in `resources/stubs/mvc/`, for example one that you published before 2.1, still wins for an MVC project, and a publish of the shared copy prints a note that names it. Each flavor has a list of the stubs that it uses, in `resources/stubs/flavors.php` of the package. The list gives the file of each stub, for example `shared/model`. Crest looks for a stub in this order: your `resources/stubs/<flavor>/`, your copy of the file of the list (for example `resources/stubs/shared/model.stub`), then the file in the package. Thus a shared copy changes only the flavors whose list names the shared file. A stub that no list names, for example a guidance text that you add for `make:responder` (`fragment-guidance-responder.stub`), works only in your `resources/stubs/<flavor>/`. `crest stub:publish` copies the stubs of the list of the flavor, each into the folder where Crest looks for it.

Two names can share one file when their text is the same. `make:provider` prints the stub `fragment-guidance-provider`, and `make:database` prints `fragment-guidance-database`. The two texts are the same, except the arguments of the database provider, so the list gives one file for both names: `fragment-guidance-register`, in `resources/stubs/shared/`, and in `resources/stubs/adr/` for ADR. For ADR, `fragment-guidance-provider-override` and `fragment-guidance-database-override` share `fragment-guidance-register-override`. A publish of one of the names copies the file, for example `crest stub:publish fragment-guidance-provider` writes `resources/stubs/shared/fragment-guidance-register.stub` (in an ADR project, `resources/stubs/adr/fragment-guidance-register.stub`), and your copy changes the text of both commands. `stub:publish` takes the name of a stub, not the name of a file, so `crest stub:publish fragment-guidance-register` stops with the error that the stub is not packaged. To change the text of one command only, put a copy with the name of the stub in `resources/stubs/<flavor>/`, for example `resources/stubs/mvc/fragment-guidance-provider.stub`. A copy that you published before 2.1 is in that folder, so it still works, for its own command only.

`stub:publish` copies a `project-*` stub, which `new`, `init` and `make:database` use, only when you give its name. See [Project stubs](#project-stubs).

## Project stubs

`crest new` writes the files of a project from the `project-*` stubs (see [Creating a project](https://crest.phalcon.io/2.2/creating-a-project)). To change them, publish them by name in the folder that the project goes into (the working directory, or `--directory`), then edit the copies. For example, `project-front` is the stub of the front controller. A project stub needs no `crest.php`. `--flavor` gives its flavor, as for `new`. Without `--flavor`, the flavor is the one of the `crest.php` in that folder, or `mvc` when the folder has no `crest.php`:

**MVC**

```bash
crest stub:publish project-front
```

**ADR**

```bash
crest stub:publish project-front --flavor=adr
```

**CLI**

```bash
crest stub:publish project-front --flavor=cli
```

**Micro**

```bash
crest stub:publish project-front --flavor=micro
```

The project stubs that more than one flavor uses are in `resources/stubs/shared/`, and a publish puts them there. A copy in `resources/stubs/<flavor>/` wins over the shared copy for that flavor, and a publish of the shared copy prints a note that names it. Crest looks for a project stub in the order of [Custom stubs](https://crest.phalcon.io/2.2/stubs). When the flavor does not have the stub and another flavor does, the error names the option to use, for example `pass --flavor=mvc`.

`crest init` and `crest make:database` also read project stubs, from the project root, for example `project-config` and `project-provider-db`. To change such a stub for a project, publish it in the project root. Without `--flavor`, the publish takes the flavor of the `crest.php` of the project, so the copy goes where `make:database` reads it:

```bash
crest stub:publish project-provider-db
```

Before `crest init`, the project has no `crest.php`, so the default is `mvc`. For `crest init` in a project that is not MVC, give the flavor:

```bash
crest stub:publish project-provider-db --flavor=adr
```

A CLI project has no web server. `project-compose`, `project-dockerfile` and `project-env` are one file for all flavors, in `resources/stubs/shared/`. The lines that are not the same for each flavor come from a part: `project-compose-ports`, `project-dockerfile-command` and `project-env-port`. The lists of ADR, MVC and Micro name the shared part, with the port and the web server. The list of CLI names its own part, in `resources/stubs/cli/`. Thus a shared copy of one of the three stubs changes all flavors, and a copy of a part changes only the flavors whose list names it.

To change a part of a CLI project, publish the CLI part. A publish with `--flavor=cli` puts it in `resources/stubs/cli/`:

```bash
crest stub:publish project-compose-ports --flavor=cli
```

A copy of `project-compose`, `project-dockerfile` or `project-env` that you published before 2.1 has the lines of the web flavors, and not the placeholder of the part. It still works for ADR, MVC and Micro. Crest does not use a part with such a copy, so a part that you publish has no effect: to use the part, publish the main stub again. For a CLI project, `crest new` stops before it writes a file, and the error tells you to publish the stub again. The publish puts the new copy in `resources/stubs/shared/`, and a copy in `resources/stubs/cli/` still wins for CLI. Thus, if the error names a copy in `resources/stubs/cli/`, delete that copy, and make your changes in the new copy in `resources/stubs/shared/`. When you make your changes again in a new copy of a main stub, a change to the lines of the port or the command goes in the part. Publish the part by name, for example `crest stub:publish project-compose-ports --flavor=mvc`, and change it there.

The README of a new project (`project-readme`) is also one file for all flavors, in `resources/stubs/shared/`. The text of each flavor comes from parts: `project-readme-intro` (the first line), `project-readme-run` (how to run the project), `project-readme-rows` (the rows of the layout table) and `project-readme-commands` (the example commands). ADR, MVC and Micro share `project-readme-run`, in `resources/stubs/shared/`. The other parts are in the folder of each flavor. A copy of `project-readme` that you published before 2.1 is in `resources/stubs/adr/` or `resources/stubs/mvc/`, so it still wins for its flavor, and Crest does not use a part with it. To use the parts, delete the old copy. `crest stub:publish project-readme` puts the new copy in `resources/stubs/shared/`. With the `--flavor` of the old copy, for example `crest stub:publish project-readme --flavor=adr`, it also prints a note while the old copy is there.

The database provider (`DbProvider`) is one file for each family. `project-provider-db` (a database server) and `project-provider-db-sqlite` (a SQLite file) share `project-provider-database`, in `resources/stubs/shared/` for MVC, CLI and Micro, and in `resources/stubs/adr/` for ADR. The lines of the connection come from a part of each name: `project-provider-db-connection` and `project-provider-db-sqlite-connection`, in the same folder. A publish of one of the names copies the file, and the copy changes the provider of both. `project-provider-database` is the name of the file, not of a stub, so `crest stub:publish project-provider-database` stops with the error that the stub is not packaged. To change the connection only, publish its part, for example `crest stub:publish project-provider-db-connection`. A copy of `project-provider-db` or `project-provider-db-sqlite` that you published before 2.1 is in `resources/stubs/adr/` or `resources/stubs/mvc/`, so it still wins, for its own database only, and Crest does not use a part with it. With the `--flavor` of the old copy, a publish of either name prints a note while the old copy is there.

A publish with no name leaves the project stubs out. It also leaves the fragment stubs (`fragment-*`) out. They hold pieces of the framework API and the guidance text that the generators print. A copy of a fragment does not get the changes of later releases. Publish a fragment by name to change it.

You can change each project stub on its own. The names that the stubs and Crest must agree on come from these placeholders:

- `{{ documentRoot }}`: the web root folder, `public`
- `{{ router }}`: the router script, `.htrouter.php`
- `{{ portVariable }}`: the port variable, `APP_PORT`
- `{{ port }}`: the default port, `8080`
- `{{ front }}`: the name of the front controller class, `AppFront`
- `{{ source }}`: the source folder, `src`
- `{{ autoloader }}`: the autoloader, `vendor/autoload.php`
- `{{ cliScript }}`: the script that runs the tasks of a CLI project, `cli.php`

The CLI stubs have no `{{ documentRoot }}`, `{{ router }}`, `{{ portVariable }}` and `{{ port }}`.

`project-compose`, `project-dockerfile` and `project-env` have `{{ composePorts }}`, `{{ dockerfileCommand }}` and `{{ envPort }}`. Crest puts the text of the part of the flavor there. `project-readme` has `{{ readmeIntro }}`, `{{ readmeRun }}`, `{{ readmeRows }}`, `{{ readmeCommands }}` and `{{ readmeLauncherCommands }}`. `project-readme-commands` has `{{ crest }}` at the start of each command: Crest renders the part two times, with `crest` for `{{ readmeCommands }}` and with `./crest` for `{{ readmeLauncherCommands }}`. `project-provider-database` has `{{ databaseConnection }}`, where Crest puts the connection part. The ADR file also has `{{ connectionArguments }}`: the variables that the connection part sets, `$dsn, $username, $password` for a server and `$dsn` for SQLite. A copy of an ADR connection part must keep these names. A connection part gets only the database values, for example `{{ databasePort }}`, `{{ databaseName }}`, `{{ databaseUser }}` and `{{ databaseFile }}`, `{{ charset }}` in MVC, CLI and Micro, and `{{ dsnDriver }}` and `{{ dsnCharset }}` in ADR. A placeholder of the project, for example `{{ project }}`, has no value in a connection part: the command stops with an error that names the placeholder. A copy of a part must end with one line end, as the packaged copy does, because the next line of the main stub follows the part. The MVC `project-readme-rows` is the exception: it ends with `{{ viewsRow }}` and no line end, because the views row has its own line end. Keep it so: a line end after `{{ viewsRow }}` puts an empty line in the table, and the `crest.php` row is then not in the table.

Keep these placeholders where the packaged copy has them. Then `serve`, `init` and the generated files agree.

`project-front`, `project-config` and `project-index` must also agree with each other on the namespace. `new` decides where each file goes: a stub cannot move its file. A published copy must use only the placeholders of the packaged copy. If a placeholder has no value, `new` stops before it writes a file.

In an MVC project, `{{ controllerPath }}`, `{{ providerNamespace }}`, `{{ providerPath }}` and `{{ viewsPath }}` come from the default paths of the flavor. A stub that depends on the view engine has the engine name in its name: `project-phtml-provider`, `project-phtml-layout` and `project-phtml-index`, and `project-volt-provider`, `project-volt-layout` and `project-volt-index`.

In a CLI project, `{{ providerNamespace }}`, `{{ providerPath }}` and `{{ taskPath }}` come from the default paths of the flavor. `project-cli` is the stub of `cli.php`.

In a Micro project, `{{ handlerNamespace }}`, `{{ handlerPath }}`, `{{ providerNamespace }}` and `{{ providerPath }}` come from the default paths of the flavor. `{{ seed }}` is the handler that answers `GET /`, `IndexHandler`. `project-front` mounts it in `routes()`, and `new` writes it from the stub `handler`. The Micro stubs have no `{{ cliScript }}`.

`project-provider-url` is the stub of the url provider of MVC and Micro, in `resources/stubs/shared/`, and a publish puts it there. A copy in `resources/stubs/mvc/` that you published before 2.2 still wins for MVC, and a publish of the shared copy prints a note that names it.

`project-provider-dispatcher` is the stub of the dispatcher of MVC and CLI. `{{ handlerNamespace }}` is the default namespace of the dispatcher: the controllers of MVC, or the tasks of CLI. `{{ handlers }}` names them in the comment of the class. The `use` line of the dispatcher class comes from `{{ dispatcherUseFirst }}` (CLI: `Phalcon\Cli\Dispatcher`) or `{{ dispatcherUseLast }}` (MVC: `Phalcon\Mvc\Dispatcher`), so the `use` lines stay sorted. A copy in `resources/stubs/mvc/` that you published before 2.1 still works for MVC, because `{{ controllerNamespace }}` keeps its value.

Volt uses `{{ }}` itself. Thus the placeholders of a Volt view stub are `[[ name ]]`, for example `[[ project ]]` in `project-volt-layout`, and `[[ url ]]` in the views of `make:scaffold` (`scaffold-volt-view-index`, `scaffold-volt-view-new` and `scaffold-volt-view-edit`). Crest replaces only `[[ name ]]` in a `.volt` file, and keeps each `{{ }}` for Volt. The other stubs, also `project-volt-provider`, use `{{ name }}`.

The service of the database and the database lines of `.env` (see [The database](https://crest.phalcon.io/2.2/creating-a-project#the-database)) come from the project stubs `project-compose-mysql`, `project-compose-mariadb`, `project-compose-pgsql`, `project-env-database` and `project-env-sqlite`. These stubs are the same in each flavor. To change one, for example the image, publish it by name in the folder that the projects go into:

```bash
crest stub:publish project-compose-mysql
```

A copy of a project stub that you published before the database option does not have the new placeholders: `{{ dependsOn }}`, `{{ databaseService }}`, `{{ databaseInstall }}`, `{{ databaseEnv }}`, `{{ databaseIgnore }}`, `{{ phql }}`, `{{ dbUse }}`, `{{ dbProvider }}`, `{{ registerProviders }}` and `{{ models }}`. When the project needs one, `new` stops before it writes a file, and names the copy:

**MVC**

```text
crest: the published stub /path/to/resources/stubs/shared/project-compose.stub has no {{ databaseService }}; publish it again with crest stub:publish project-compose --flavor=mvc --force, and make your changes in it again
```

**ADR**

```text
crest: the published stub /path/to/resources/stubs/shared/project-compose.stub has no {{ databaseService }}; publish it again with crest stub:publish project-compose --flavor=adr --force, and make your changes in it again
```

Without a database, and without `--camel-case` and `--get-set`, such a copy works as before.

The MVC `project-front` also has `{{ viewUse }}`, `{{ viewProvider }}` and `{{ implicitView }}`, and the MVC part `project-readme-rows` has `{{ viewsRow }}`, for a project with no views. A copy from before them works for a project with views. For `--template-engine=none`, `new` stops on a copy of `project-front` with no `{{ implicitView }}`.

`project-config` has `{{ templateEngine }}`, and `project-composer` has `{{ volt }}`, for a Volt project. A copy from before them works for phtml. For `--template-engine=volt`, `new` stops on a copy of `project-config` with no `{{ templateEngine }}`, and on a copy of `project-composer` with no `{{ volt }}` for `--phalcon=v6`.

Source: https://crest.phalcon.io/2.2/stubs/index.mdx
