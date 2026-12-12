VvvebJs in local_pg
===================

Upstream: https://github.com/givanz/VvvebJs (Apache-2.0, see LICENSE)
Copied from commit 8cac22cff99b8bc701c408aa8e887fa702755336 (2026-04-01).

Only the files the visual editor (local/pg/design.php) loads are kept:
- editor.html: body of upstream editor.html, without its scripts (design.php adds them).
- css/editor.css, css/vvvebjs-editor-helpers.css
- js/bootstrap.min.js, js/popper.min.js
- libs/builder: builder.js, undo.js, inputs.js, plugin-media.js, plugin-coloris.js,
  components-common.js, components-html.js, components-bootstrap5.js, icons/
- libs/media, libs/coloris, libs/autocomplete
- fonts: woff/woff2 files only.

Not upstream code: local_pg.js (the glue with local_pg), local_pg_components.js, local_pg_seo.js,
local_pg_templates.js and this file.

Local changes
-------------
- css/editor.css: font-face rules point at the woff/woff2 files only.
- libs/builder/builder.js:
  - Vvveb.Builder.rootSelector and Vvveb.Builder.getRoot(): the editable root is the page
    content wrapper (#local-pg-editable) of canvas.php instead of the canvas body.
    Used by _frameLoaded, SectionList.getSections, TreeList and FileManager.
  - Vvveb.NewSection.insert(): appends to the root when there is no section.
  - SectionList "+" button of the sections list: calls the afterDrop() of the section, like drops do.

Upgrading
---------
Copy the files listed above from the new release, then redo the local changes
(search builder.js for "local_pg").
