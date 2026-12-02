#!/usr/bin/env bash
# Tests that `npm version <patch|minor|major>` makes a deployable release: it bumps package.json AND the desktop app's
# version in desktop/pubspec.yaml in ONE commit, tags it vX.Y.Z, and scripts/ci/check-release.sh accepts that tag.
# Runs in a throwaway git repository. Run: tests/ci/npm-version.test.sh
set -euo pipefail

root="$(cd "$(dirname "$0")/../.." && pwd)"
pubspec=desktop/pubspec.yaml
repo="$(mktemp -d)"
trap 'rm -rf "$repo"' EXIT
failures=0
check() { # check <description> <command…>
	local name="$1"; shift
	if "$@" > /dev/null 2>&1; then echo "  ✅ $name"; else echo "  ❌ $name"; failures=$((failures + 1)); fi
}
git_quiet() { git -C "$repo" -c user.name=t -c user.email=t@t "$@" > /dev/null 2>&1; }
pubspec_version() { sed -nE 's/^version:[[:space:]]*([^[:space:]]+).*/\1/p' "$repo/$pubspec"; }

echo "npm version"
mkdir -p "$repo/desktop" "$repo/scripts/ci"
cp "$root/package.json" "$root/.npmrc" "$repo/"
cp "$root/scripts/sync-app-version.mjs" "$repo/scripts/"
cp "$root/scripts/ci/check-release.sh" "$repo/scripts/ci/"
printf 'name: x\nversion: 1.0.0+7\n\nenvironment:\n  sdk: ">=3.0.0 <4.0.0"\n' > "$repo/$pubspec"
(cd "$repo" && npm pkg set version=1.0.0)
git_quiet init -b master
git_quiet add -A
git_quiet commit -m init

log="$(cd "$repo" && GIT_AUTHOR_NAME=t GIT_AUTHOR_EMAIL=t@t GIT_COMMITTER_NAME=t GIT_COMMITTER_EMAIL=t@t \
	npm version minor 2>&1)" || { echo "  ❌ npm version minor failed"; echo "$log"; exit 1; }

check "package.json is bumped to 1.1.0"                   test "$(node -p "require('$repo/package.json').version")" = 1.1.0
check "pubspec version is bumped, build number is kept"   test "$(pubspec_version)" = 1.1.0+7
check "the rest of pubspec.yaml is untouched"             grep -q '^  sdk: ">=3.0.0 <4.0.0"$' "$repo/$pubspec"
check "tag v1.1.0 is created"                             git -C "$repo" rev-parse -q --verify refs/tags/v1.1.0
check "commit message is \"Release <version>\"" test "$(git -C "$repo" log -1 --format=%s)" = "Release 1.1.0"
check "pubspec is part of the tagged commit"              sh -c "git -C '$repo' show v1.1.0:$pubspec | grep -q '^version: 1.1.0+7$'"
check "nothing is left uncommitted"                       test -z "$(git -C "$repo" status --porcelain)"
check "the release check accepts the tag" \
	env -C "$repo" RELEASE_TAG=v1.1.0 MAIN_BRANCH_REF=master GITHUB_STEP_SUMMARY=/dev/null scripts/ci/check-release.sh

# package.json bumped by hand, pubspec forgotten: the release check must refuse the tag.
(cd "$repo" && npm pkg set version=1.2.0)
git_quiet commit -am "1.2.0 by hand"
git_quiet tag v1.2.0
check "a tag whose pubspec version was not bumped is refused" \
	sh -c "! env -C '$repo' RELEASE_TAG=v1.2.0 MAIN_BRANCH_REF=master GITHUB_STEP_SUMMARY=/dev/null scripts/ci/check-release.sh"

[[ "$failures" -eq 0 ]] && echo "All npm version tests passed" || { echo "$failures npm version test(s) failed"; exit 1; }
