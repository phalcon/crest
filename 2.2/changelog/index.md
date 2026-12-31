---
title: "Changelog"
description: "The changes of each release of Phalcon Crest 2.2."
version: "2.2"
---

> Documentation Index
> Fetch the complete documentation index at: https://crest.phalcon.io/llms.txt
> Use this file to discover all available pages before exploring further.

# Changelog

The changes of each release that this documentation covers, newest first. The source is [`CHANGELOG.md`](https://github.com/phalcon/crest/blob/master/CHANGELOG.md) of the repository.

## [Unreleased]

### Added

- Added the 2.2 documentation as a pre-release. [#17](https://github.com/phalcon/crest/issues/17)
- Added the Micro flavor: `crest new --flavor micro` makes a Phalcon Micro project with handler classes and no views, `crest init` finds a Micro application, and `make:model`, `make:database` and `make:provider` run in a `micro` project. [#17](https://github.com/phalcon/crest/issues/17)
- Added `make:handler` for a Micro project: it writes a handler in `src/Handlers/` and prints the collection that mounts it in `routes()` of the front, with a prefix from the name (`UserProfiles` gives `/user-profiles`). [#17](https://github.com/phalcon/crest/issues/17)

### Changed

- Changed the folder of the url provider stub of MVC: it is a shared stub, so `stub:publish project-provider-url` puts it in `resources/stubs/shared/`. A copy in `resources/stubs/mvc/` still reaches an MVC project. [#17](https://github.com/phalcon/crest/issues/17)
- Changed the flavor that `crest init` proposes: it counts only the folders that one flavor alone has. A folder of two or more flavors, for example `src/Models` or `src/Middleware`, counts for none, so an MVC application with `src/Handlers` and `src/Middleware` stays `mvc`. [#17](https://github.com/phalcon/crest/issues/17)

[Unreleased]: https://github.com/phalcon/crest/commits/master
[keep_a_changelog]: https://keepachangelog.com/en/1.0.0/
[semantic_versioning]: https://semver.org/spec/v2.0.0.html

Source: https://crest.phalcon.io/2.2/changelog/index.mdx
