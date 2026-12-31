---
title: "Configuration"
description: "The keys of crest.php, the project file, with the file that crest new writes for each flavor."
version: "2.2"
---

> Documentation Index
> Fetch the complete documentation index at: https://crest.phalcon.io/llms.txt
> Use this file to discover all available pages before exploring further.

# Configuration

`crest.php` is the project file (see [The project file](https://crest.phalcon.io/2.2/how-crest-works#the-project-file)). This section shows its keys. The examples show the file that `crest new` writes for each flavor:

**MVC**

```php
return [
    'flavor'    => 'mvc',
    'namespace' => 'App',
    'bootstrap' => App\AppFront::class,
    'models'    => [
        // Property names in camelCase. A change renames the properties of
        // each model, so choose before the first make:model.
        'camelCase' => false,
        // Protected properties with a getter and a setter for each, as
        // devtools --get-set. A change changes the base of each model.
        'getSet'    => false,
        // The class name of a table, when the default name does not fit,
        // e.g. 'user_logins' => 'Login'.
        'classes'   => [],
    ],
    'paths'     => [
        'command'    => 'src/Command',
        'controller' => 'src/Controllers',
        'form'       => 'src/Forms',
        'model'      => 'src/Models',
        'module'     => 'src/Modules',
        'provider'   => 'src/Providers',
        'views'      => 'themes/default',
    ],
    'runtime'   => ['type' => 'docker', 'service' => 'app'],
];
```

**ADR**

```php
return [
    'flavor'    => 'adr',
    'namespace' => 'App',
    'bootstrap' => App\AppFront::class,
    'paths'     => [
        'action'     => 'src/Action',
        'command'    => 'src/Command',
        'middleware' => 'src/Middleware',
        'provider'   => 'src/Provider',
        'repository' => 'src/Repository',
        'responder'  => 'src/Responder',
    ],
    'runtime'   => ['type' => 'docker', 'service' => 'app'],
];
```

**CLI**

```php
return [
    'flavor'    => 'cli',
    'namespace' => 'App',
    'bootstrap' => App\AppFront::class,
    'models'    => [
        // Property names in camelCase. A change renames the properties of
        // each model, so choose before the first make:model.
        'camelCase' => false,
        // Protected properties with a getter and a setter for each, as
        // devtools --get-set. A change changes the base of each model.
        'getSet'    => false,
        // The class name of a table, when the default name does not fit,
        // e.g. 'user_logins' => 'Login'.
        'classes'   => [],
    ],
    'paths'     => [
        'command'  => 'src/Command',
        'model'    => 'src/Models',
        'provider' => 'src/Providers',
        'task'     => 'src/Tasks',
    ],
    'runtime'   => ['type' => 'docker', 'service' => 'app'],
];
```

**Micro**

```php
return [
    'flavor'    => 'micro',
    'namespace' => 'App',
    'bootstrap' => App\AppFront::class,
    'models'    => [
        // Property names in camelCase. A change renames the properties of
        // each model, so choose before the first make:model.
        'camelCase' => false,
        // Protected properties with a getter and a setter for each, as
        // devtools --get-set. A change changes the base of each model.
        'getSet'    => false,
        // The class name of a table, when the default name does not fit,
        // e.g. 'user_logins' => 'Login'.
        'classes'   => [],
    ],
    'paths'     => [
        'command'    => 'src/Command',
        'handler'    => 'src/Handlers',
        'middleware' => 'src/Middleware',
        'model'      => 'src/Models',
        'provider'   => 'src/Providers',
        'views'      => false,
    ],
    'runtime'   => ['type' => 'docker', 'service' => 'app'],
];
```

A key that is not in the file takes its default: `flavor` `mvc`, `namespace` `App`, the default paths of the flavor (the paths in the examples above), and the host runtime. `crest new` writes the `runtime` key, with docker by default (see [Creating a project](https://crest.phalcon.io/2.2/creating-a-project)). Thus the host default does not apply to a new project.

`crest config:show` shows the keys of `crest.php` with their values and their origins, except `namespaces` and `new`. `declared`: `crest.php` sets the key. `default`: `crest.php` does not set the key, or sets it to `null`, and Crest uses its default value. Each key of `paths` has its own origin.

In an MVC project, `'views' => false` is a project with no views (see [The MVC project](https://crest.phalcon.io/2.2/creating-a-project#the-mvc-project)). `config:show` then shows `none` for `views`. A Micro project has no views yet, so `crest new` writes `'views' => false` for it (see [The Micro project](https://crest.phalcon.io/2.2/creating-a-project#the-micro-project)). There, `config:show` shows no `views` row.

In an MVC project, `templateEngine` is the view engine: `'templateEngine' => 'volt'` for Volt views (see [Volt](https://crest.phalcon.io/2.2/creating-a-project#volt)). No key is `phtml`. `crest new --template-engine=volt` writes the key, and `config:show` shows it. `make:scaffold` writes the views of this engine.

The `runtime` key says where the project commands run (see [The runtime](https://crest.phalcon.io/2.2/how-crest-works#the-runtime)).

The `paths` key gives a folder for each kind of file that Crest writes. Crest gets the namespace of a path from the psr-4 map of `composer.json`. Thus a psr-4 entry must cover each path: `src/Action` under `App\ => src/` gives `App\Action`. For a folder that no psr-4 entry covers, give the namespace in the `namespaces` key:

**MVC**

```php
return [
    'paths'      => ['controller' => 'app/Controllers'],
    'namespaces' => ['controller' => 'Shop\Controllers'],
];
```

**ADR**

```php
return [
    'paths'      => ['action' => 'app/Handlers'],
    'namespaces' => ['action' => 'Shop\Handlers'],
];
```

The `models` key changes the names that `make:model` gives in an MVC, a CLI or a Micro project. `classes` gives a class to a table, and `camelCase` gives camelCase property names. `getSet` gives protected properties with a getter and a setter for each. The option `--get-set` of phalcon-devtools (see [References](https://crest.phalcon.io/2.2/introduction#references)) does the same. `crest new` and `crest init` write the key for an MVC, a CLI or a Micro project, with `'camelCase' => false` and `'getSet' => false`. `crest new --camel-case` and `--get-set` give `true`. `crest config:show` shows the key. See [Names](https://crest.phalcon.io/2.2/models#names) and [Getters and setters](https://crest.phalcon.io/2.2/models#getters-and-setters):

```php
return [
    'models' => [
        'classes'   => ['users' => 'User'],
        'camelCase' => true,
        'getSet'    => true,
    ],
];
```

`models.schema` gives the schema of the tables: `make:model` and `make:scaffold` then read the tables of that schema, and each base calls `setSchema()`. See [The schema](https://crest.phalcon.io/2.2/models#the-schema).

Crest reads `vendor-dir` and `bin-dir` as composer does. It uses `COMPOSER_VENDOR_DIR` and `COMPOSER_BIN_DIR` first, then `config` in `composer.json`, then `vendor` and `<vendor-dir>/bin`. The hand-off runs `<bin-dir>/crest`, and `serve` checks `<vendor-dir>/autoload.php`. With the docker runtime, composer runs in the container, so Crest reads only `composer.json`, and the two folders must be relative. Crest does not expand `~` or `$VAR` in these values: use a relative or an absolute path.

Source: https://crest.phalcon.io/2.2/configuration/index.mdx
