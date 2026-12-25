/**
 * The values of the site. The docs kit reads them (the nimbus config, the
 * banners, the version picker, the web app manifest, the social cards and
 * their checks, the changelog pages). This file has values only.
 */

/** The name of the docs (the nimbus `title`). */
export const SITE_TITLE = "Phalcon Crest";

/** The package of the mark after the name in the nav (`crest`: the copy public/crest-mark.svg), or empty for none. */
export const SITE_MARK = "crest";

/** The description of the docs (the nimbus `description`). A page can have its own. */
export const SITE_DESCRIPTION =
  "Phalcon Crest. The command line application of Phalcon: it creates and runs projects, generates code, and shows information about a project.";

/** The name of the web app manifest: the site part only, so that a home screen does not cut it. */
export const SITE_SHORT_NAME = "Crest";

/** The address of the site. */
export const SITE_URL = "https://crest.phalcon.io";

/** The repository of the site: the GitHub link of the nav and the address of the social cards. */
export const REPOSITORY = "https://github.com/phalcon/crest";

/** The alternative text of the social image. */
export const SOCIAL_IMAGE_ALT = "Phalcon Crest documentation preview";

/** A GA4 measurement id, or empty for no analytics. */
export const GOOGLE_ANALYTICS_ID = "";

/** The texts of the social cards; the title and the tagline are the ones of the site card (og.png). */
export const CARD = {
  kicker: "Phalcon · Crest",
  pills: ["crest.phalcon.io"],
  text: "The documentation of Phalcon Crest.",
  title: "crest",
  tagline: "the command line of Phalcon.",
};

/** The stable releases, newest first. The first one is where `/` and `/latest/` lead. */
export const STABLE_VERSIONS = ["2.1", "2.0", "1.1", "1.0"];

/** Versions that are published but not stable yet, with their tag. */
export const PRERELEASES = { "2.2": "dev" };

/** Versions that are no longer maintained. */
export const DEPRECATED = [];

/** The changelog of the repository (paths from the repository root, newest first). */
export const CHANGELOG = {
  repository: "https://github.com/phalcon/crest",
  branch: "master",
  files: ["CHANGELOG.md"],
};
