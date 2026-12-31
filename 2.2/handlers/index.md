---
title: "Generating Handlers"
description: "Generate the handlers of a Micro project with make:handler, and mount them in routes() of the front."
version: "2.2"
---

> Documentation Index
> Fetch the complete documentation index at: https://crest.phalcon.io/llms.txt
> Use this file to discover all available pages before exploring further.

# Generating Handlers

**Micro** For Micro projects (see the flavor table in [Overview](https://crest.phalcon.io/2.2/introduction)).

In a Micro project, `make:handler` writes a handler of a Phalcon Micro application:

```bash
crest make:handler UserProfiles
```

```text
Created src/Handlers/UserProfilesHandler.php
Nothing mounts it yet. Add its collection to routes() in your front controller:

    (new Collection())
        ->setHandler(\App\Handlers\UserProfilesHandler::class, true)
        ->setPrefix('/user-profiles')
        ->get('/', 'index'),

Then GET /user-profiles runs index(). The project has no views, so the handler returns its response.

In a project with another front controller, mount the collection with $app->mount().
```

In the `Created` line, Crest prints the full path of the file. The examples of this line in this document show the path from the project root.

`UserProfilesHandler` extends `Phalcon\Di\Injectable`, so it gets its services from the default DI container, for example `$this->response`. Its `index()` returns the response with the JSON `{"status":"ok"}`, as `IndexHandler` of a new project does. Crest then prints the collection that mounts the handler. The `handler` path in `crest.php` sets the folder of the handlers (see [Configuration](https://crest.phalcon.io/2.2/configuration)).

If the file exists, Crest stops. Add `--force` to write the file again.

## The prefix

The prefix of the routes of a handler is `/` and the class without `Handler`, in lowercase, with a `-` between the words: `UserProfilesHandler` gives `/user-profiles`. Crest puts a `-` before each uppercase letter except the first. Thus `APIKeys` gives `/a-p-i-keys`, and `Send_Emails` gives `/send_-emails`. To use another prefix, change it in the collection.

Micro compares the prefix with the URI that the client sends, and a client encodes each letter that is not ASCII: `/Ünits` arrives as `/%C3%9Cnits`. Thus use only ASCII letters in the name of a handler, or change the prefix in the collection.

Micro calls the handler by its class, not through a dispatcher. Thus the name can start with a lowercase letter: `users` gives `usersHandler` on `/users`.

Crest stops before it writes a file on a name that gives the suffix two times in the class name, for example `UsersHandlerHandler`, or `Usershandler` (which gives `UsershandlerHandler`). Crest also stops on `Handler` alone, in any case, and on `HandlerHandler`, because no name is left without the suffix. `UsersHandler` gives `UsersHandler`.

## Mount the handler

Paste the collection that Crest prints into `routes()` of `src/AppFront.php`, next to the collection of `IndexHandler` (see [The Micro front](https://crest.phalcon.io/2.2/booting#the-micro-front)):

```php
private function routes(): array
{
    return [
        (new Collection())
            ->setHandler(\App\Handlers\UserProfilesHandler::class, true)
            ->setPrefix('/user-profiles')
            ->get('/', 'index'),
        (new Collection())
            ->setHandler(\App\Handlers\IndexHandler::class, true)
            ->get('/', 'index'),
    ];
}
```

`true` makes the collection lazy: Micro makes the handler at the first request to one of its routes. Micro puts the prefix before the pattern of each route of the collection. The pattern `/` gives the prefix alone, so `GET /user-profiles` runs `index()`.

One collection can mount more methods of the handler, with one call for each route. For example, `->post('/', 'create')` runs `create()` for `POST /user-profiles`. Each method of a handler returns the response.

In a project with another front controller, mount the collection on the `Phalcon\Mvc\Micro` application with `$app->mount()`.

## The not-found handler

A URI with no route gets the status 404 and `{"status":"not found"}`. The not-found handler is in `run()` of the front. To change the answer, change that handler.

## A handler that uses models

A Micro project has models, as an MVC project has (see [Generating Models](https://crest.phalcon.io/2.2/models)). `make:model` writes them into `src/Models`, and the `db` service of the project connects them to the database (see [Adding a Database](https://crest.phalcon.io/2.2/database)). A handler uses a model as a controller does:

```php
use App\Models\Users;

public function index(): ResponseInterface
{
    return $this->response->setJsonContent(['users' => Users::count()]);
}
```

Source: https://crest.phalcon.io/2.2/handlers/index.mdx
