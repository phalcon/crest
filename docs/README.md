# The documentation site

The site of this package, built with the Phalcon docs kit
([`@phalcon/docs-kit`](https://github.com/phalcon/assets/tree/master/docs-kit)).
The kit has the components, the layouts, the styles and the scripts; this
folder has the values of the site (`src/lib/site.mjs`), the pages
(`src/content/docs-<version>/`) and the sidebars (`src/sidebar/<version>.mjs`).

The folder is not in the Composer package (`/docs export-ignore` in
`.gitattributes`, and `archive.exclude` in `composer.json`).

- Serve it locally: `docs/serve` (then http://localhost:<port of package.json>).
- Build and check it: see the guide of the kit.

The guide of the kit lists the files of a site, the `docs-kit` commands, and
how to add a version.

## The Command reference

The flavors table of `introduction.mdx` and the command sections of
`commands.mdx` (the newest version folder) come from the command definitions
of crest. `composer docs` (`tests/Support/Docs/write-reference.php`) writes
them. Run it in the container of crest, from the root of the repository:

```bash
docker exec crest-app sh -c 'cd /srv && composer docs'
```

Do not edit the text between the markers `{/* crest:flavors:start */}` and
`{/* crest:flavors:end */}`, and between `{/* crest:commands:start */}` and
`{/* crest:commands:end */}`: change the command definitions, then run
`composer docs`. A test of the PHP suite
(`tests/Unit/Docs/CommandReferenceTest.php`) fails when a page is not the same
as the definitions.

## The changelog

The changelog page of each version comes from `CHANGELOG.md` at the root of
the repository. To change a page, change `CHANGELOG.md`: add an entry to its
group under `## [Unreleased]`, in the format of phalcon, cphalcon and crest:

```markdown
## [Unreleased]

### Fixed

- The description of the change [#<number>](https://github.com/phalcon/crest/issues/<number>)
```

The groups are `### Added`, `### Changed`, `### Fixed` and `### Removed`.
