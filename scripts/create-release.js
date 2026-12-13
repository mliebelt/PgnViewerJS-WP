const fs = require("fs");
const { ZipArchive } = require("archiver");
const path = require("path");

const output = fs.createWriteStream("pgnviewerjs-wp.zip");
const archive = new ZipArchive({
  zlib: { level: 9 }, // Sets the compression level.
});

output.on("close", function () {
  console.log(archive.pointer() + " total bytes");
  console.log(
    "archiver has been finalized and the output file descriptor has closed.",
  );
});

archive.on("error", function (err) {
  throw err;
});

archive.pipe(output);

// Add the directories
archive.directory("css/", "css");
// Leave out source maps and precompressed copies: WordPress only loads js/*.js, they would
// only make the plugin bigger (dist.js.map alone is 2.6 MB).
archive.directory("js/", "js", (entry) =>
  /\.(map|gz)$/.test(entry.name) ? false : entry,
);

// Add individual files
archive.file("pgnviewerjs.php", { name: "pgnviewerjs.php" });
archive.file("readme.txt", { name: "readme.txt" });

archive.finalize();
