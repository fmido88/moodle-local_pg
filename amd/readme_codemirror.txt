CodeMirror 6.0.2 (MIT, https://github.com/codemirror/)

amd/src/codemirror.js is a rollup bundle of the CodeMirror 6 packages used by the css and js boxes of the page editor.
It is not edited by hand. The file starts with an eslint-disable comment so that Moodle's lint skips the generated code
without reporting the file as ignored.

To update it, build a new bundle of the same packages, replace amd/src/codemirror.js (keep the first line) and run
grunt amd for the plugin.
