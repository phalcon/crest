# The documentation site: notes for agents

- The site is built with the Phalcon docs kit (`@phalcon/docs-kit`, a folder of
  phalcon/assets). Read its README before a change: it lists the files of a
  site and the `docs-kit` commands.
- Change only the values (`src/lib/site.mjs`), the pages
  (`src/content/docs-<version>/`) and the sidebars (`src/sidebar/<version>.mjs`).
  A change of a component, a layout, a style or a script belongs in the kit.
- Do not edit the generated files (`src/components.ts`, `src/content.config.ts`,
  `src/versions.generated.mjs`, `src/pages/`, the changelog pages): git ignores
  them, and `docs-kit register` and `docs-kit changelog` write them.
- Do not edit the synced files (`astro.config.ts`, `tsconfig.json`,
  `pnpm-workspace.yaml`, `nimbus.json`, `serve`): `docs-kit sync` writes them.
- No tools on the host: the Node commands run in the `phalcon-docs` image, with
  `TMPDIR` in a folder of the repository.
- The flavors table of `introduction.mdx` and the command sections of
  `commands.mdx` come from the command definitions of crest: `composer docs`
  writes them (`docker exec crest-app sh -c 'cd /srv && composer docs'`). Do
  not edit the text between the markers `{/* crest:flavors:start */}` and
  `{/* crest:flavors:end */}`, and between `{/* crest:commands:start */}` and
  `{/* crest:commands:end */}`: change the definition of the command
  (`define()`), then run `composer docs`.
  `tests/Unit/Docs/CommandReferenceTest.php` fails when a page is not the same
  as the definitions.
- The changelog pages come from `CHANGELOG.md` at the root of the repository:
  add an entry under `## [Unreleased]`, in its group (`### Added`,
  `### Changed`, `### Fixed`, `### Removed`), as
  `- Text [#<number>](<the address of the issue>)`.
