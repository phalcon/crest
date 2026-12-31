---
title: "Changelog"
description: "The changes of each release of Phalcon Crest 2.1."
version: "2.1"
---

> Documentation Index
> Fetch the complete documentation index at: https://crest.phalcon.io/llms.txt
> Use this file to discover all available pages before exploring further.

# Changelog

The changes of each release that this documentation covers, newest first. The source is [`CHANGELOG.md`](https://github.com/phalcon/crest/blob/master/CHANGELOG.md) of the repository.

## [2.1.0](https://github.com/phalcon/crest/releases/tag/v2.1.0) (2026-12-25)

### Added

- Added the 2.1 documentation as a pre-release. [#12](https://github.com/phalcon/crest/issues/12)
- Added the CLI flavor: `crest new --flavor cli` makes a Phalcon CLI project, `make:task` writes a task, `crest init` finds a CLI application, and `make:model`, `make:database` and `make:provider` run in a `cli` project. [#12](https://github.com/phalcon/crest/issues/12)
- Added the skeleton package `phalcon/crest-skeleton-cli` for `composer create-project`: each crest release from 2.1.0 makes it from the `crest new --flavor=cli` output (Phalcon v6, PHP 8.2 or later), and CI tests it with `php cli.php main` in the container. [#185](https://github.com/phalcon/crest/issues/185)

### Changed

- Changed the folder of the MVC stubs of models and providers, and of the text that tells you how to register the database provider: they are in `resources/stubs/shared/`. `stub:publish` copies them to `resources/stubs/shared/` of the project. A copy that a project published in `resources/stubs/mvc/` still wins. [#12](https://github.com/phalcon/crest/issues/12)
- Changed `serve`: it stops in a `cli` project, which has no web server. [#12](https://github.com/phalcon/crest/issues/12)
- Changed the stub lookup: each flavor uses the stubs of its list in `resources/stubs/flavors.php`. Crest looks in `resources/stubs/<flavor>/` of the project, then for the project copy of the file of the list, then for the file in the package. `stub:publish` copies the files of the list of the flavor. MVC and CLI share the stubs of the database provider (`project-provider-db`, `project-provider-db-sqlite`), in `resources/stubs/shared/`: `stub:publish` copies them there, and the copy changes both flavors. A copy in `resources/stubs/mvc/` of a project still wins for MVC only. All flavors use one file of `project-compose`, `project-dockerfile` and `project-env`, in `resources/stubs/shared/`. The lines of the port and the web server come from a part of the flavor (`project-compose-ports`, `project-dockerfile-command`, `project-env-port`), and CLI has its own parts in `resources/stubs/cli/`. A copy of one of the three stubs from before 2.1 still works for ADR and MVC; `crest new --flavor=cli` stops on it before it writes a file, and tells you to publish it again. MVC and CLI use one file of `project-provider-dispatcher`, in `resources/stubs/shared/`: the flavor gives the `use` line of the dispatcher class, and the namespace and the name of its controllers or tasks. A copy in `resources/stubs/mvc/` from 2.0 still works for MVC. `stub:publish` of a `project-*` stub with no `--flavor` takes the flavor of the `crest.php` in the folder, so that in a project `make:database` reads the copy. A folder with no `crest.php`, also a project before `crest init`, still gets `mvc`. A copy in `resources/stubs/shared/` of a project changes only the flavors whose list names the shared file. A stub that no list names, for example a guidance text that a project adds, works only in `resources/stubs/<flavor>/`. Crest no longer reads a copy in `resources/stubs/shared/` of a stub whose file is in the folder of the flavor, for example `shared/controller.stub` in an MVC project: move such a copy to `resources/stubs/<flavor>/`. Two names can share one file: an entry of a list can be the file with the list of its names. `fragment-guidance-provider` and `fragment-guidance-database` share `fragment-guidance-register` (in `resources/stubs/shared/`, and in `resources/stubs/adr/` for ADR), and the two `-override` stubs of ADR share `fragment-guidance-register-override`. The text that `make:provider` and `make:database` print does not change. A copy under one of the names in `resources/stubs/<flavor>/` from 2.0 still works, for its own command only. All flavors use one file of `project-readme`, in `resources/stubs/shared/`. The text of each flavor comes from parts (`project-readme-intro`, `project-readme-run`, `project-readme-rows`, `project-readme-commands`). The README of an ADR or MVC project does not change. A copy of `project-readme` in `resources/stubs/adr/` or `resources/stubs/mvc/` from 2.0 still wins. The database provider is one file for each family: `project-provider-db` and `project-provider-db-sqlite` share `project-provider-database` (in `resources/stubs/shared/` for MVC and CLI, in `resources/stubs/adr/` for ADR). The lines of the connection come from a part (`project-provider-db-connection`, `project-provider-db-sqlite-connection`). The `DbProvider` of a project does not change. A copy under one of the names in `resources/stubs/<flavor>/` from 2.0 still wins, for its own database only. The new component `Crest\Catalog` has the lists (`Catalog`, `StubList`), the paths (`StubPaths`) and the lookup (`Locator`). [#187](https://github.com/phalcon/crest/issues/187)
- Changed the crest that a new project requires: `crest new` writes `"phalcon/crest": "^2.1"` in `require-dev`, because a CLI project needs Crest 2.1. A project that Crest 2.0 made keeps `^2.0`, which allows 2.1 (see the page Upgrading to 2.0). [#12](https://github.com/phalcon/crest/issues/12)

[Unreleased]: https://github.com/phalcon/crest/commits/master
[keep_a_changelog]: https://keepachangelog.com/en/1.0.0/
[semantic_versioning]: https://semver.org/spec/v2.0.0.html

Source: https://crest.phalcon.io/2.1/changelog/index.mdx
