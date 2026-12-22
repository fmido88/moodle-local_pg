js-beautify 1.15.4 (MIT, https://github.com/beautifier/js-beautify/)

amd/src/beautifier.js is the js-beautify bundle that formats the css and js of the page editor.
It is not edited by hand. The file starts with an eslint-disable comment so that Moodle's lint skips the generated code
without reporting the file as ignored.

To update it, replace amd/src/beautifier.js with a new bundle (keep the first line) and run grunt amd for the plugin.
