---
title: "Introduction"
description: "What Crest is, and the two flavors of project that it works with: MVC and ADR."
version: "2.0"
---

> Documentation Index
> Fetch the complete documentation index at: https://crest.phalcon.io/llms.txt
> Use this file to discover all available pages before exploring further.

# Introduction

Crest is a command line application for Phalcon. It generates code, shows information about a project, and creates and runs projects.

Crest works with two flavors of project, `mvc` and `adr`:

- **MVC** (Model-View-Controller): models, views and controllers, in the layout of [vokuro][vokuro] and [invo][invo], the Phalcon sample applications.
- **ADR** (Action-Domain-Responder): an action for each route, and a responder that the action calls. A route is an HTTP method and a path that the application answers, for example `GET /`. The action answers the route, and the responder makes the response. An ADR project can also have middleware: classes that a request goes through before it gets to the action.

The table shows the flavors that each command works in. A command for one flavor only stops with an error in a project of the other flavor:

| Command | ADR | MVC |
|---|---|---|
| `about` | ✓ | ✓ |
| `config:show` | ✓ | ✓ |
| `container:list` | ✓ | — |
| `down` | ✓ | ✓ |
| `event:list` | ✓ | — |
| `guide` | ✓ | ✓ |
| `init` | ✓ | ✓ |
| `install` | ✓ | ✓ |
| `list` | ✓ | ✓ |
| `make:action` | ✓ | — |
| `make:command` | ✓ | ✓ |
| `make:controller` | — | ✓ |
| `make:database` | ✓ | ✓ |
| `make:middleware` | ✓ | — |
| `make:model` | — | ✓ |
| `make:module` | — | ✓ |
| `make:provider` | ✓ | ✓ |
| `make:repository` | ✓ | — |
| `make:responder` | ✓ | — |
| `make:scaffold` | — | ✓ |
| `new` | ✓ | ✓ |
| `route:list` | ✓ | — |
| `serve` | ✓ | ✓ |
| `stub:publish` | ✓ | ✓ |
| `up` | ✓ | ✓ |

The error names the flavor of the project and the flavors that the command supports:

```text
crest: make:responder does not support the 'mvc' flavor of this project; it supports: adr
```

To start, see [Installation](https://crest.phalcon.io/2.0/installation) and [Quick start](https://crest.phalcon.io/2.0/quick-start).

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

Source: https://crest.phalcon.io/2.0/introduction/index.mdx
