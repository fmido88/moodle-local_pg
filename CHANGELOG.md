# Changelog

All notable changes of **local_pg** (page builder) and its companion theme **theme_seo** are listed here,
newest first. Versions follow `version.php` of each plugin. Moodle 5.2.

The work is done in phases. Every phase ships PHPUnit and Behat tests.

## 1.8.0 (after local_pg 1.7.0)

### Added (Moodle app, Arabic)
- **Moodle app add-on** (`db/mobile.php`): a "Pages" entry in the main menu lists the pages the user may see, a page opens inside the app
  (scripts and forms do not run there, forms and special pages offer "Open on the website"), and links to pages
  (`p.php`, `index.php` and the router) open in the app. Arabic language pack (app strings) and automatic text direction. Tests: `tests/output/mobile_test.php`, `tests/behat/mobile_links.feature`.

## Released in 1.7.0 (after local_pg 1.6.0)

### Fixed and added (local_pg hardening)
- **Deleting a page** now also deletes the form responses collected on it, and re-parents its child pages
  (`helper::delete_page()`).
- **Forms** refuse answers that are too long and limit submissions per visitor (5 in 10 minutes) and per form
  (30 a minute); the honeypot field is `inert`.
- **Page CSS** is handed to the page with `json_encode`; unbalanced CSS is dropped.
- **Router** (`/local/pg/<shortname>`) now answers 404 for an unknown page and applies the same access rules as
  `index.php` (faq/support redirects, guest login, visibility); the routed URL is the page URL.
- **Events:** page created, updated and deleted; form response submitted and deleted.
- **Retention:** new setting "Keep form responses for (days)" and a nightly task that deletes older responses.
- **Responses** report can be downloaded (CSV and the other report formats).

### Added (theme_seo 3.4.0): Google Search Console, Analytics and indexing
- URL Inspection, search performance and GA4 report actions in the SEO manager of a page, through a service
  account. A queue sends pages to the Google Indexing API within a daily quota; IndexNow pings Bing, Yandex,
  Naver and Seznam.

### Added (theme_seo 3.1.0): AEO and GEO analysis
- **Three scores.** The checks of the analyzer are in three groups with a score each: **SEO** (search engines),
  **AEO** (answer engines: featured snippets, voice answers, AI answers) and **GEO** (generative engines: being
  read, trusted and cited by AI assistants). The report page, the SEO panel of the site and the SEO panel of the
  visual editor show them in tabs; the analysis table has AEO and GEO score columns
  (`theme_seo_analysis.aeoscore` and `geoscore`, new). A page that cannot be opened scores 0 in every group.
- **AEO checks:** question headings, direct answers (8 to 60 words under each question), answer-first lead
  paragraph, keyword definition ("X is...", Arabic "هو"), concise opening sentences for voice, lists and tables,
  FAQPage/QAPage/HowTo structured data (and its validity), snippet controls (`nosnippet`, `max-snippet`,
  `data-nosnippet`).
- **GEO checks:** AI crawlers in `robots.txt` (answer and search bots such as OAI-SearchBot, PerplexityBot,
  Claude-SearchBot, Googlebot and Bingbot are a problem when blocked; training bots such as GPTBot, ClaudeBot,
  Google-Extended and CCBot are only reported), content in the html without scripts, authorship, freshness
  (modified date), publisher entity (Organization structured data with sameAs), outside sources, facts and
  quotations, sections of passage size under headings, and `llms.txt` (reported only).
- **More accurate SEO checks:** title width in pixels, Flesch reading ease for English, generic link texts
  ("click here", "اضغط هنا"), required properties of structured data (Article, Course, FAQPage, Organization...),
  heading order and repeated headings, declared language against the language of the text (Arabic detection),
  viewport, address quality, image size and lazy loading, hreflang.
- The page parser also reads sections, lists, tables, quotes, author, publication and modification dates and the
  structured data nodes; `robots.txt` is parsed with the longest-match rules of RFC 9309, wildcards included.
- The live score of the visual editor shows the three scores and runs the checks that make sense on a draft.
- Needs a database upgrade (two new columns).

### Fixed (visual editor)
- **Pages list.** The files panel of VvvebJS pointed at its static demo folder. It now lists the pages of the site:
  clicking a page opens it in the editor, *Add page* opens the add form, rename opens the page settings,
  delete opens the delete confirmation, duplicate is hidden. Leaving with unsaved changes asks first.
  The Vvveb logo is a *Back* button.
- **Thumbnails.** `Vvveb.baseUrl` was wrong because the script URL has a `?v=` suffix, so component
  thumbnails and the helper stylesheet came from a 404 address.
- **Preview of the editor** now renders the draft on the server (`preview.php`) in the real layout, so it
  matches the real page; before it only hid the panels of the canvas.
- **Dragging.** An element can no longer be dropped inside itself or outside the page content, a move
  released outside the canvas is cancelled, and the green placeholder and `is-dragged` are never left in
  the content or the saved HTML.
- **Undo and redo** of moves and of inserts next to removed nodes (`undo.js`) and the saved state after
  undoing everything.

### Added (visual editor)
- **Layout selector** in the editor top bar: the canvas is rendered in the chosen Moodle layout
  (`canvas.php?layout=`) and the layout is saved with the page.
- **Advanced editing** dialog (hidden by default) for the page CSS and JavaScript, applied live to the
  canvas (CSS) and saved with the page. The `save_content` web service takes an optional `settings`
  structure (layout, css, js), checked like the page form; ignored for language variants.
- Canvas wrapper uses the same `generalbox` box as the real page.
- Behat: `editor_tools.feature` (pages list, thumbnails, layout, advanced, preview, drag and undo) and
  PHPUnit tests of the settings.

### Fixed
- **Preview of a page that is not saved yet.** Pressing *Preview* on the Add page form no longer needs
  a page id or page context: the title is formatted in the system context, and the name, title, layout and
  content may be empty while the draft is previewed.
- **Preview of a new page started from a template.** The content editor is hidden when a template is
  chosen, so the chosen template is sent with the preview request and rendered as the content
  (with its CSS when the page CSS is empty). It needs the permission to use templates.
- **Preview window size.** The preview modal now uses 95% of the window width and height, with no
  padding, and the frame fills it. Before, it was a small 16:9 box.

### Added
- **Image optimisation.** Pictures uploaded in the visual editor are resized to a maximum width
  (setting `maximagewidth`, 1920 by default, 0 keeps the size) and can be converted to WebP when that
  makes them smaller (setting `imagewebp`, quality in `imagequality`). Animated gifs, svg and other
  files are not touched. Images after the first one in a page get `loading="lazy"` and
  `decoding="async"` (`local_pg\images`).
- **Pages report on report builder.** The pages list (`pages_admin.php`) is now a report builder
  system report with filters, sorting, and edit and delete actions checked per page
  (`reportbuilder\local\entities\page`, `systemreports\pages`). The old `table_sql` class
  `local_pg\table\pages` is removed. The forms and responses lists were already report builder reports,
  and the responses are already exported and deleted by the privacy provider.
- **CI.** GitHub workflows of both plugins follow the official moodle-plugin-ci template
  (lint, phpmd, code checker, phpdoc, validate, savepoints, mustache, grunt, PHPUnit, Behat with Chrome)
  on Moodle 5.0, 5.1 and main with MariaDB and PostgreSQL. The code checker and phpdoc steps do not fail
  the build yet, until the existing warnings are cleaned.
- More built-in templates (all text from language strings, so they can be translated):
  - Sections: Testimonials, Frequently asked questions, Numbers, Pricing plans, Team, Contact us.
  - Blocks: Callout box, Quote, Button.
  - Pages: Contact us, Frequently asked questions, Pricing, Coming soon.
- PHPUnit: every string token of every built-in template must have a language string; preview of a new page.
- Behat: preview of a new page started from a template, and the preview is large.

## local_pg 1.6.0 (2026121200) - Phase 6, templates

### Added
- Table `local_pg_templates` (name, type `page|section|block`, content, css, user and times) with a unique
  index on type and name. Saving with the same type and name replaces the template.
- Capability `local/pg:managetemplates` (manager by default, risk config and XSS) to save, rename and
  delete templates. Anyone who can add or edit pages can use them.
- **Save as template** in the visual editor: the "Save as reusable" button opens a dialog (name and
  type: section, block or page), and the top bar has a "Save as template" button for the whole page.
- Saved and built-in templates in the Sections and Blocks panels of the editor, each with a generated
  preview image. Moodle blocks inside a template (like the course list) render when it is inserted.
- **Start from template** list on the Add page form (hides the content editor).
- **Page templates** admin page (Site administration > Appearance) with rename and delete.
- Files of a template are kept in the system context (file area `template`) and copied into the page
  when the template is used, so a page keeps its images when the template is deleted.
  The same copying now applies when pasting content from another page; files of pages the user cannot
  see are not copied (`local_pg\files::import`).
- Built-in templates: `samples/{type}_{key}.html` with `[[str:x]]` tokens replaced by the string
  `builtin_x`. Included: Welcome banner, Three features, Course list, Call to action, About us page,
  Landing page.
- Web service `local_pg_save_template`. Privacy metadata for the new table.
- Tests: `templates_test.php` (9 tests) and `templates.feature` (3 scenarios).

### Changed
- `vvvebjs/libs/builder/builder.js`: the "+" button of the sections list calls an optional `afterDrop`
  of the section (marked "local_pg", listed in `vvvebjs/readme_moodle.txt`), so blocks render.
- Editor content cleaning moved to `Vvveb.localPgClean`, now also cleaning the root element.

### Removed
- The old "samples" feature (`local_pg_get_sample`, `load_samples`, `load-sample.js`). It never worked:
  a typo in a path, a web service name that did not match its JavaScript, and an empty sample.

## local_pg 1.5.0 (2026121100) - Phase 5, full editor and page meta

### Added
- Meta fields per page: description, keywords and share image (description and keywords per language),
  read by theme_seo through `serve::get_meta()`.
- Moodle blocks in pages as empty placeholders (`data-local-pg-block`), filled by `blocks\manager`
  (never mustache sections).
- Class based Bootstrap properties in the editor (`local_pg_components.js`) instead of the style tab.
- SEO panel in the editor (`local_pg_seo.js`) with live score, search result and social share previews,
  using the web service `local_pg_analyse_draft` (nothing is stored).
- Footer links to pages behind the setting `local_pg/footerlinks` (off by default).

### Changed
- Pages cache is application wide; every writer calls `helper::purge_caches()` (this also purges the
  theme_seo cache). Navigation and footer rows are cached in a `navigation` definition.
- `preview.php` accepts only a POST with a valid sesskey.

## local_pg 1.x (Phase 4) - visual editor

### Added
- Visual editor based on a trimmed fork of VvvebJS in `vvvebjs/` with a Bootstrap 5 and Moodle
  component set (`design.php`).
- `canvas.php` renders the page in its real selected layout; only the content wrapper is editable.
- Saving through the web service `local_pg_save_content`, with the sesskey. Media through `editor_files.php`.
- The Arabic (RTL) canvas is supported.

## theme_seo 3.0.0 (2026121000) - Phases 2 and 3

### Added
- Server side SEO analyzer replacing the English-only library: check classes in `classes/analysis/checks`
  (title and description length, keyword in title, description, headings and intro, keyword density,
  secondary keywords, headings, image alt text, links, readability, content length, canonical, indexable,
  social tags, structured data, accessibility, performance), with Arabic normalization.
- Analysis runs on demand only, never on normal page views. Results are stored in `theme_seo_analysis`.
- Site report page, scheduled sitemap and crawl tasks, optional Google PageSpeed Insights (API key setting,
  public URLs only).
- Extra robots directives per page, and robots.txt rules as a setting (existing rules kept without the
  sitemap line).

### Fixed
- Bugs and performance problems of the earlier theme code (Phase 2).

## local_pg - Phase 1, security and links

### Fixed
- Security hardening of the plugin and a link checker. (Phase 1 was done in an earlier session; the
  details of this entry are less complete than the later ones.)

## Earlier

- 2026090800: tables `local_pg_collector_forms` and `local_pg_collector_data` (form collector).
- 2025020200: table `local_pg_langs` (page translations).
- theme_seo 2026041201: `contextid`, `insitemap`, `schema_markup`, `usermodified` and time fields.

## Known limitations

- Users who can edit only some pages (no site wide page permission) can list templates in the editor but
  see their images only after the page is saved.
- Adding a section with the "+" button of the editor cannot be undone (VvvebJS behaviour).
- Page templates inserted inside the editor come wrapped in `div.local-pg-template`.
- Built-in template texts are English unless the language pack translates the `builtin_*` strings.
- The Behat suite on Windows can fail at a random step because of a Moodle core cache file race
  (`cachestore_file` rename); each scenario passes alone.
