import { test } from "node:test";
import assert from "node:assert/strict";

import { PRERELEASES, SITE_DESCRIPTION, SITE_TITLE, STABLE_VERSIONS } from "./site.mjs";

test("the site is the documentation of Phalcon Crest, and 2.1 is the newest stable version", () => {
  assert.equal(SITE_TITLE, "Phalcon Crest");
  assert.match(SITE_DESCRIPTION, /command line/);
  assert.deepEqual(STABLE_VERSIONS, ["2.1", "2.0", "1.1", "1.0"]);
});

test("2.2 is a pre-release with the tag dev", () => {
  assert.deepEqual(PRERELEASES, { "2.2": "dev" });
});
