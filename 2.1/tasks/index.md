---
title: "Generating Tasks"
description: "Generate the tasks of a CLI project with make:task, and run them with cli.php."
version: "2.1"
---

> Documentation Index
> Fetch the complete documentation index at: https://crest.phalcon.io/llms.txt
> Use this file to discover all available pages before exploring further.

# Generating Tasks

**CLI** For CLI projects (see the flavor table in [Overview](https://crest.phalcon.io/2.1/introduction)).

In a CLI project, `make:task` writes a task of a Phalcon CLI application:

```bash
crest make:task Cleanup
```

```text
Created src/Tasks/CleanupTask.php
Run it with:

    php cli.php cleanup

The dispatcher finds it only when its default namespace is this namespace:

    $dispatcher->setDefaultNamespace('App\Tasks');
```

In the `Created` line, Crest prints the full path of the file. The examples of this line in this document show the path from the project root.

`CleanupTask` extends `Phalcon\Cli\Task` and has a `mainAction()` that prints one line. Crest then prints the command that runs the task, and the default namespace that the dispatcher needs. A project from `crest new --flavor=cli` already has a dispatcher with this default namespace, in `src/Providers/DispatcherProvider.php`. The `task` path in `crest.php` sets the folder of the tasks (see [Configuration](https://crest.phalcon.io/2.1/configuration)).

If the file exists, Crest stops. Add `--force` to write the file again.

## The name of a task

The dispatcher makes the class of the task from the name on the command line. The name is the class without `Task`, in lowercase, with a `-` between the words: `SendEmailsTask` runs with `php cli.php send-emails`.

Thus the name must give a class that the dispatcher can find from a task name. Crest stops on `cleanup` (the name `cleanup` looks for `CleanupTask`), on `Send_Emails`, and on a name that gives the suffix two times in the class name, for example `CleanupTaskTask`, or `Cleanuptask` (which gives `CleanuptaskTask`). `CleanupTask` gives `CleanupTask`.

## How a task runs

`cli.php` in the project root runs the tasks:

```bash
php cli.php <task> <action> <params>
```

- `<task>` is the name of the task. With no task, `cli.php` runs `main` (`MainTask`).
- `<action>` is the name of the action without `Action`. With no action, `cli.php` runs `main` (`mainAction()`).
- `<params>` are the remaining words of the command line. The dispatcher gives them to the action as its arguments, in the same order, as strings.

For example, this action removes the files that are older than a number of days:

```php
public function oldAction(string $days): void
{
    // ...
}
```

```bash
php cli.php cleanup old 30
```

In the project container, run the same command with `docker compose exec app` (see [Running a Project](https://crest.phalcon.io/2.1/running)).

## The exit status

`cli.php` exits with the int that the action returns. An action that returns no int exits with 0. Thus a script or a scheduler that runs the task can see that it failed:

```php
public function mainAction(): int
{
    // ...

    return 1;
}
```

## A task that uses models

A CLI project has models, as an MVC project has (see [Generating Models](https://crest.phalcon.io/2.1/models)). `make:model` writes them into `src/Models`, and the `db` service of the project connects them to the database (see [Adding a Database](https://crest.phalcon.io/2.1/database)). A task uses a model as a controller does:

```php
use App\Models\Users;

public function mainAction(): void
{
    echo Users::count() . PHP_EOL;
}
```

Source: https://crest.phalcon.io/2.1/tasks/index.mdx
