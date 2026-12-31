---
title: "Introduction"
description: "What Crest is, and the four flavors of project that it works with: MVC, ADR, CLI and Micro."
version: "2.2"
---

> Documentation Index
> Fetch the complete documentation index at: https://crest.phalcon.io/llms.txt
> Use this file to discover all available pages before exploring further.

# Introduction

Crest is a command line application for Phalcon. It generates code, shows information about a project, and creates and runs projects.

Crest works with four flavors of project, `mvc`, `adr`, `cli` and `micro`:

- **MVC** (Model-View-Controller): models, views and controllers, in the layout of [vokuro][vokuro] and [invo][invo], the Phalcon sample applications.
- **ADR** (Action-Domain-Responder): an action for each route, and a responder that the action calls. A route is an HTTP method and a path that the application answers, for example `GET /`. The action answers the route, and the responder makes the response. An ADR project can also have middleware: classes that a request goes through before it gets to the action.
- **CLI**: a Phalcon CLI application, with tasks that run from the command line and no web server. A task is a class with actions, and `php cli.php <task> <action>` runs one (see [Generating Tasks](https://crest.phalcon.io/2.2/tasks)). A CLI project can also have models and a database, as an MVC project.
- **Micro**: a Phalcon Micro application, with handler classes that answer the routes and no dispatcher. The front of the project mounts each handler on its routes. A Micro project has no views yet. It can also have models and a database, as an MVC project.

The table shows the flavors that each command works in. A command stops with an error in a project of a flavor that it does not support:

| Command | ADR | CLI | Micro | MVC |
|---|---|---|---|---|
| `about` | ✓ | ✓ | ✓ | ✓ |
| `config:show` | ✓ | ✓ | ✓ | ✓ |
| `container:list` | ✓ | — | — | — |
| `down` | ✓ | ✓ | ✓ | ✓ |
| `event:list` | ✓ | — | — | — |
| `guide` | ✓ | ✓ | ✓ | ✓ |
| `init` | ✓ | ✓ | ✓ | ✓ |
| `install` | ✓ | ✓ | ✓ | ✓ |
| `list` | ✓ | ✓ | ✓ | ✓ |
| `make:action` | ✓ | — | — | — |
| `make:command` | ✓ | ✓ | ✓ | ✓ |
| `make:controller` | — | — | — | ✓ |
| `make:database` | ✓ | ✓ | ✓ | ✓ |
| `make:handler` | — | — | ✓ | — |
| `make:middleware` | ✓ | — | — | — |
| `make:model` | — | ✓ | ✓ | ✓ |
| `make:module` | — | — | — | ✓ |
| `make:provider` | ✓ | ✓ | ✓ | ✓ |
| `make:repository` | ✓ | — | — | — |
| `make:responder` | ✓ | — | — | — |
| `make:scaffold` | — | — | — | ✓ |
| `make:task` | — | ✓ | — | — |
| `new` | ✓ | ✓ | ✓ | ✓ |
| `route:list` | ✓ | — | — | — |
| `serve` | ✓ | ✓ | ✓ | ✓ |
| `stub:publish` | ✓ | ✓ | ✓ | ✓ |
| `up` | ✓ | ✓ | ✓ | ✓ |

The error names the flavor of the project and the flavors that the command supports:

```text
crest: make:responder does not support the 'mvc' flavor of this project; it supports: adr
```

To start, see [Installation](https://crest.phalcon.io/2.2/installation) and [Quick start](https://crest.phalcon.io/2.2/quick-start).

## References

- [Crest - GitHub Repository][github]
- [Crest on Packagist][packagist]
- [Phalcon Devtools][devtools]
- [Phalcon Migrations][migrations]

[devtools]: https://docs.phalcon.io/latest/devtools
[github]: https://github.com/phalcon/crest
[invo]: https://github.com/phalcon/invo
[migrations]: https://migrations.phalcon.io
[packagist]: https://packagist.org/packages/phalcon/crest
[vokuro]: https://github.com/phalcon/vokuro

Source: https://crest.phalcon.io/2.2/introduction/index.mdx
