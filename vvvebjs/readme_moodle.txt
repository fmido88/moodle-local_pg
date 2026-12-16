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
local_pg_templates.js, local_pg_page.js (pages list, layout, advanced css/js, preview) and this file.

Local changes
-------------
- css/editor.css: font-face rules point at the woff/woff2 files only.
- libs/builder/builder.js:
  - Vvveb.Builder.rootSelector and Vvveb.Builder.getRoot(): the editable root is the page
    content wrapper (#local-pg-editable) of canvas.php instead of the canvas body.
    Used by _frameLoaded, SectionList.getSections, TreeList and FileManager.
  - Vvveb.NewSection.insert(): appends to the root when there is no section.
  - SectionList "+" button of the sections list: calls the afterDrop() of the section, like drops do.
  - Vvveb.baseUrl: the script url has a ?v= version, so the folder is found with the file name and query removed
    (thumbnails of the components and the editor helper css came from a broken address before).
  - Dragging: dropping on the root of the page content puts the element inside it (before and after the root were
    outside the content, so the element was lost from the saved page).
  - Dragging: an element is not dropped inside itself or outside the page content, and an element being moved
    that is released outside the page is put back (the green placeholder and is-dragged were left in the content).
- libs/builder/undo.js: no implicit globals; undo and redo of a move append mutation.target (upstream appended a
  stale global node); hasChanges() is false again after everything is undone.

Upgrading
---------
Copy the files listed above from the new release, then redo the local changes
(search builder.js for "local_pg").
