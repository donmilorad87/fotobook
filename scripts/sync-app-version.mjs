// Copies the version from package.json into desktop/pubspec.yaml, so the desktop app carries the released version.
// Flutter's build number (the part after "+") is kept. Runs as the npm "version" hook:
// `npm version patch|minor|major` bumps package.json, runs this, then commits both and tags vX.Y.Z.
import { readFileSync, writeFileSync } from 'node:fs';

const pubspecFile = 'desktop/pubspec.yaml';
const { version } = JSON.parse(readFileSync('package.json', 'utf8'));
const source = readFileSync(pubspecFile, 'utf8');
const versionLine = /^version:[ \t]*[^\s+]+(\+\d+)?[ \t]*$/m;

if (!/^\d+\.\d+\.\d+$/.test(version)) throw new Error(`package.json version "${version}" is not X.Y.Z`);
if (!versionLine.test(source)) throw new Error(`No "version:" line in ${pubspecFile}`);

writeFileSync(pubspecFile, source.replace(versionLine, (_line, build = '') => `version: ${version}${build}`));
console.log(`${pubspecFile}: version ${version}`);
