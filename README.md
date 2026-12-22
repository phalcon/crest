# <img src="docs/public/crest-mark.svg" height="22" alt=""> Phalcon Crest

[![Latest Version][packagist-version-badge]][packagist-version-link]
[![PHP Version][php-version-badge]][packagist-version-link]
[![Total Downloads][packagist-downloads-badge]][packagist-downloads-link]
[![License][license-badge]][license-link]

[![Crest CI][crest-ci-badge]][crest-ci-link]
[![Quality Gate Status][sonar-quality-badge]][sonar-link]
[![Coverage][sonar-coverage-badge]][sonar-link]
[![PDS Skeleton][pds-skeleton-badge]][pds-skeleton-link]

[![Discord][discord-badge]][discord-link]
[![Contributors][contributors-badge]][contributors-link]
[![OpenCollective Backers][oc-backers-badge]][oc-backers-link]
[![OpenCollective Sponsors][oc-sponsors-badge]][oc-sponsors-link]

Crest is a command line application for Phalcon. It generates code, shows information about a project, and creates and runs projects. For the three flavors of project that Crest works with, MVC (Model-View-Controller), ADR (Action-Domain-Responder) and CLI (a Phalcon command line application), see [Introduction](https://crest.phalcon.io/latest/introduction). The documentation is at <https://crest.phalcon.io>.

## Requirements

- PHP `^8.2`, with the `tokenizer` extension (`ext-tokenizer`; PHP turns it on by default)
- Phalcon v5, the `ext-phalcon` C extension (`^5.24.1`), or Phalcon v6, the `phalcon/phalcon` PHP implementation (`^6`). Crest itself needs neither of them to run

## Install

In a project, install Crest as a dev dependency. This copy is the project Crest, in `vendor/bin/crest` (see [The global Crest and the project Crest](https://crest.phalcon.io/latest/how-crest-works#the-global-crest-and-the-project-crest)):

```bash
composer require --dev phalcon/crest
```

To create projects, also install Crest globally. The global composer `vendor/bin` folder must be in your `PATH`:

```bash
composer global require phalcon/crest
```

On a host with docker and no PHP, one command creates a project, starts it and installs it (see [The setup script](https://crest.phalcon.io/latest/creating-a-project#the-setup-script)):

```bash
curl -fsSL https://phalcon.io/crest-setup | sh -s -- my-app
```

With PHP and composer on the host, `composer create-project` creates a project with no global Crest (see [With composer create-project](https://crest.phalcon.io/latest/creating-a-project#with-composer-create-project)):

```bash
composer create-project phalcon/crest-skeleton-mvc my-app
```

## Quick start

```bash
crest new my-app
cd my-app
./crest up
./crest install
```

`./crest up` starts the containers, and `./crest install` installs the composer dependencies. Then `GET /` answers on http://localhost:8080/. For an ADR project, PHP on the host, and the other ways, see [Quick Start](https://crest.phalcon.io/latest/quick-start).

## Documentation

The documentation is at <https://crest.phalcon.io>. For the commands and their options, see [Command Reference](https://crest.phalcon.io/latest/commands), or run `crest <command> --help`.

## Development

```bash
docker compose up -d
docker exec crest-app composer install
docker exec crest-app composer test
docker exec crest-app composer cs
docker exec crest-app composer analyze
```

Set `PHALCON_VARIANT=v6` in `.env` and rebuild to test against `phalcon/phalcon` instead of the C extension.

### Database tests

`make:model` reads the database of the project. Its tests are in `tests/Database`, and they run on SQLite, MySQL 8.4, MariaDB 11.4 and PostgreSQL 18. `docker compose up -d` starts the servers as the services `mysql`, `mariadb` and `postgres`. The `DATA_*` lines of `resources/.env.example` tell the tests where the servers are: copy them into `.env`, then run `docker compose up -d --build --force-recreate`, so that `crest-app` gets the new values.

```bash
docker exec crest-app composer test-db
docker exec crest-app composer test-db-sqlite
```

`test-db` runs the four suites. `test-db-sqlite`, `test-db-mysql`, `test-db-mariadb` and `test-db-pgsql` run one suite. `composer test` runs no database test. `composer test-coverage` and Infection run the unit tests and the SQLite tests in one run (`resources/full/phpunit.xml`).

**Warning:** a database suite removes each table of its database, before and after each test. The `DATA_*` values must name a database that only the tests use. Run one suite at a time on a database. A MySQL, MariaDB or PostgreSQL suite stops when its `DATA_*_NAME` value is not set.

A container built with `PHALCON_VARIANT=v6` has no C extension, so the commands above run the v6 path. To run the v6 path in the v5 container, use `php -n`. `php -n` does not load the C extension, `pdo_mysql` or `pdo_pgsql`, so load the PDO driver with `-d extension=`:

```bash
docker exec crest-app php -n vendor/bin/phpunit -c resources/phpunit.sqlite.xml
docker exec crest-app php -n -d extension=pdo_mysql vendor/bin/phpunit -c resources/phpunit.mysql.xml
docker exec crest-app php -n -d extension=pdo_mysql vendor/bin/phpunit -c resources/phpunit.mariadb.xml
docker exec crest-app php -n -d extension=pdo_pgsql vendor/bin/phpunit -c resources/phpunit.pgsql.xml
```

## License

BSD-3-Clause. See [LICENSE](LICENSE).

<!-- Badges -->
[packagist-version-badge]:   https://img.shields.io/packagist/v/phalcon/crest?include_prereleases&style=flat-square&logo=packagist&logoColor=white
[packagist-version-link]:    https://packagist.org/packages/phalcon/crest
[packagist-downloads-badge]: https://img.shields.io/packagist/dt/phalcon/crest?style=flat-square&logo=packagist&logoColor=white
[packagist-downloads-link]:  https://packagist.org/packages/phalcon/crest/stats
[php-version-badge]:         https://img.shields.io/packagist/php-v/phalcon/crest?style=flat-square&logo=php&logoColor=white
[license-badge]:             https://img.shields.io/github/license/phalcon/crest?style=flat-square&logo=opensourceinitiative&logoColor=white
[license-link]:              https://github.com/phalcon/crest/blob/master/LICENSE
[crest-ci-badge]:            https://github.com/phalcon/crest/actions/workflows/main.yml/badge.svg?branch=master
[crest-ci-link]:             https://github.com/phalcon/crest/actions/workflows/main.yml
[sonar-quality-badge]:       https://sonarcloud.io/api/project_badges/measure?project=phalcon_crest&metric=alert_status
[sonar-coverage-badge]:      https://sonarcloud.io/api/project_badges/measure?project=phalcon_crest&metric=coverage
[sonar-link]:                https://sonarcloud.io/summary/new_code?id=phalcon_crest
[pds-skeleton-badge]:        https://img.shields.io/badge/pds-skeleton-blue.svg?style=flat-square
[pds-skeleton-link]:         https://github.com/php-pds/skeleton
[discord-badge]:             https://img.shields.io/discord/310910488152375297?label=Discord&logo=discord&style=flat-square
[discord-link]:              https://phalcon.io/discord
[contributors-badge]:        https://img.shields.io/github/contributors/phalcon/crest?style=flat-square&logo=github&logoColor=white
[contributors-link]:         https://github.com/phalcon/crest/graphs/contributors
[oc-backers-badge]:          https://img.shields.io/opencollective/backers/phalcon?style=flat-square&logo=opencollective&logoColor=white
[oc-backers-link]:           https://opencollective.com/phalcon
[oc-sponsors-badge]:         https://img.shields.io/opencollective/sponsors/phalcon?style=flat-square&logo=opencollective&logoColor=white
[oc-sponsors-link]:          https://opencollective.com/phalcon
