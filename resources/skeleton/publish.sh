#!/bin/sh
#
# This file is part of the Phalcon Crest.
#
# (c) Phalcon Team <team@phalcon.io>
#
# For the full copyright and license information, please view the LICENSE
# file that was distributed with this source code.
#
# Puts a skeleton into a clone of its repository, commits it and tags it
# (#31). It prints the refs to push, one on each line, and pushes nothing:
# the release workflow pushes them.
#
#   sh resources/skeleton/publish.sh <skeleton> <clone> <tag>
#
# A published tag never moves. A re-run with the same content does nothing.
# master moves only for the highest version: a patch on an older line gets
# its tag only.
set -eu

if [ "$#" -ne 3 ]; then
    echo 'usage: publish.sh <skeleton> <clone> <tag>' >&2
    exit 1
fi

skeleton=$1
clone=$2
tag=$3

# A release tag only: v, then three parts of digits. A branch name, a
# pre-release or a typing error must not become a tag that never moves.
version=${tag#v}
case $version in
    "$tag" | *[!0-9.]* | .* | *. | *..* | *.*.*.*) release=no ;;
    *.*.*) release=yes ;;
    *) release=no ;;
esac

if [ "$release" = no ]; then
    echo "publish.sh: the tag $tag is not a release tag (vMAJOR.MINOR.PATCH)" >&2
    exit 1
fi

git() {
    command git -C "$clone" \
        -c user.name='github-actions[bot]' \
        -c user.email='41898282+github-actions[bot]@users.noreply.github.com' \
        "$@"
}

# The files of the skeleton and no others: a file that the skeleton does not
# have any more goes too.
find "$clone" -mindepth 1 -maxdepth 1 ! -name .git -exec rm -rf {} +
cp -a "$skeleton"/. "$clone"/
git add -A
tree=$(git write-tree)

if git rev-parse -q --verify "refs/tags/$tag" >/dev/null; then
    if [ "$(git rev-parse "$tag^{tree}")" = "$tree" ]; then
        exit 0
    fi

    echo "publish.sh: the tag $tag exists with other content; a published tag never moves" >&2
    exit 1
fi

master=$(git rev-parse -q --verify refs/heads/master || true)
highest=$({ git tag --list 'v*'; echo "$tag"; } | sort -V | tail -n 1)

if [ -n "$master" ] && [ "$(git rev-parse "$master^{tree}")" = "$tree" ]; then
    commit=$master
else
    if [ -n "$master" ]; then
        commit=$(git commit-tree "$tree" -p "$master" -m "crest $tag")
    else
        commit=$(git commit-tree "$tree" -m "crest $tag")
    fi

    if [ "$highest" = "$tag" ]; then
        git update-ref refs/heads/master "$commit"
        echo refs/heads/master
    fi
fi

git tag "$tag" "$commit"
echo "refs/tags/$tag"
