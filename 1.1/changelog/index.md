---
title: "Changelog"
description: "The changes of each release of Phalcon Crest 1.1."
version: "1.1"
---

> Documentation Index
> Fetch the complete documentation index at: https://crest.phalcon.io/llms.txt
> Use this file to discover all available pages before exploring further.

# Changelog

The changes of each release that this documentation covers, newest first. The source is [`CHANGELOG.md`](https://github.com/phalcon/crest/blob/master/CHANGELOG.md) of the repository.

## [1.1.0](https://github.com/phalcon/crest/releases/tag/v1.1.0) (2026-12-19)

### Added

- Added the section "With composer create-project" to the page Creating a project: the two skeleton packages, what the host needs, the values that `crest-skeleton.php` sets, the lock command, `--no-install`, `--no-scripts`, and what to do after an error. Installation, Quick Start and the README link to it. [#31](https://github.com/phalcon/crest/issues/31)
- Added the command `guide`: it asks what you want to do, then shows the crest command to run, with its arguments and the options that you change. Outside a project, it shows `crest new` or `crest init`. [#126](https://github.com/phalcon/crest/issues/126)
- Added the 1.1 version of the documentation, as a pre-release. [#126](https://github.com/phalcon/crest/issues/126)
- Added the rules between options to the commands: `--help` and the command reference show them, and `guide` offers the allowed values and asks again when a choice breaks a rule. [#155](https://github.com/phalcon/crest/issues/155)
- Added the tables of the database to `guide`, for `make:model`, `make:repository` and `make:scaffold`. [#155](https://github.com/phalcon/crest/issues/155)

### Changed

- The command checks the rules between its options before it starts. Some error texts change, for example `make:database` gives `unknown driver 'oracle'; expected mariadb, mysql, pgsql or sqlite`. [#155](https://github.com/phalcon/crest/issues/155)
- The base class `Crest\Console\Command\Command` has a new method `rules()`, internal in 1.1. A package command that has its own method `rules()` must rename it. [#155](https://github.com/phalcon/crest/issues/155)

[Unreleased]: https://github.com/phalcon/crest/commits/master
[keep_a_changelog]: https://keepachangelog.com/en/1.0.0/
[semantic_versioning]: https://semver.org/spec/v2.0.0.html

Source: https://crest.phalcon.io/1.1/changelog/index.mdx
