// Copies the bundled pgn-viewer library from node_modules into js/.
// Only the files the plugin ships: dist.js (loaded by pgnviewerjs.php) and its license file.
// Usage: npm run bundle (also part of npm run build)
const fs = require("fs");
const path = require("path");

const lib = path.join("node_modules", "@mliebelt", "pgn-viewer", "lib");
const version = JSON.parse(
  fs.readFileSync(path.join("node_modules", "@mliebelt", "pgn-viewer", "package.json"), "utf8"),
).version;

for (const file of ["dist.js", "dist.js.LICENSE.txt"]) {
  fs.copyFileSync(path.join(lib, file), path.join("js", file));
}
console.log(`Copied @mliebelt/pgn-viewer ${version} (dist.js, dist.js.LICENSE.txt) to js/`);
