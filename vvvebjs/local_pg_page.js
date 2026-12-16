// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * The page in the visual editor: the pages list of local_pg (instead of the static files list of
 * VvvebJS), the layout, the advanced css and js of the page, the real preview and the warning about
 * unsaved changes.
 *
 * Not an AMD module: VvvebJS is a set of global scripts loaded by design.php.
 *
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* global Vvveb, localPgEditor, bootstrap */
(function(cfg) {
    'use strict';

    var str = cfg.strings;
    var pageinfo = cfg.page;

    // The values saved on the server, to send only what changed.
    var saved = {layout: pageinfo.layout, css: pageinfo.css, js: pageinfo.js};
    var state = {layout: pageinfo.layout, css: pageinfo.css, js: pageinfo.js, forceDirty: false, restore: null, leaving: false};
    var getContent = null;

    var esc = function(text) {
        var div = document.createElement('div');
        div.textContent = text === null || text === undefined ? '' : String(text);
        return div.innerHTML.replace(/"/g, '&quot;');
    };

    /**
     * Is there anything to save: edits in the canvas, or a layout, css or js change.
     * @returns {boolean}
     */
    function isDirty() {
        return state.forceDirty || state.layout !== saved.layout || state.css !== saved.css || state.js !== saved.js
            || (Vvveb.Undo && Vvveb.Undo.hasChanges());
    }

    function enableSave() {
        document.querySelectorAll('#top-panel .save-btn').forEach(function(button) {
            button.removeAttribute('disabled');
        });
    }

    /**
     * Go to another address of the site, after asking when something is not saved.
     * @param {string} url
     */
    function leaveTo(url) {
        if (isDirty() && !window.confirm(str.unsaved)) {
            return;
        }
        state.leaving = true;
        window.location.href = url;
    }

    /**
     * The settings that changed since the last save, for the save web service.
     * @returns {Object|null}
     */
    function getSettings() {
        if (!pageinfo.cansettings) {
            return null;
        }
        var settings = {};
        ['layout', 'css', 'js'].forEach(function(key) {
            if (state[key] !== saved[key]) {
                settings[key] = state[key];
            }
        });
        return Object.keys(settings).length ? settings : null;
    }

    /**
     * The settings were saved.
     */
    function markSaved() {
        saved = {layout: state.layout, css: state.css, js: state.js};
        state.forceDirty = false;
    }

    // The editor is for the page, the logo of VvvebJS leads to its own web site.
    var logo = document.querySelector('#top-panel a[href*="vvveb.com"]');
    if (logo) {
        logo.setAttribute('href', cfg.returnurl);
        logo.removeAttribute('target');
        logo.setAttribute('title', str.back);
        logo.className = 'btn btn-light btn-sm float-start me-1 local-pg-back';
        logo.innerHTML = '<i class="la la-arrow-left"></i> ' + esc(str.back);
        logo.addEventListener('click', function(event) {
            event.preventDefault();
            leaveTo(cfg.returnurl);
        });
    }

    // The pages of the site instead of files.
    var pageByName = {};
    cfg.pages.forEach(function(item) {
        pageByName[item.current ? 'page' : 'p' + item.id] = item;
    });

    /**
     * The pages for the pages list of VvvebJS: the current one is the canvas.
     * @returns {Object}
     */
    function getPages() {
        var pages = {};
        cfg.pages.forEach(function(item) {
            var name = item.current ? 'page' : 'p' + item.id;
            pages[name] = {
                name: name,
                filename: name,
                file: name,
                title: item.title,
                url: item.current ? cfg.canvasurl : item.viewurl,
                folder: '',
            };
        });
        if (!pages.page) {
            pages.page = {name: 'page', filename: 'page', file: 'page', title: cfg.title, url: cfg.canvasurl, folder: ''};
        }
        return pages;
    }

    var loadPage = Vvveb.FileManager.loadPage;
    Vvveb.FileManager.loadPage = function(name) {
        if (name === 'page') {
            return loadPage.apply(Vvveb.FileManager, arguments);
        }
        if (pageByName[name]) {
            leaveTo(pageByName[name].editurl);
        }
    };

    Vvveb.FileManager.deletePage = function(element) {
        var item = pageByName[element.dataset.page];
        if (item && item.deleteurl) {
            leaveTo(item.deleteurl);
        }
    };

    // Rename opens the page settings, a page cannot be duplicated here.
    Vvveb.FileManager.renamePage = function(element, event, duplicate) {
        var item = pageByName[element.dataset.page];
        if (item && !duplicate) {
            leaveTo(item.settingsurl);
        }
    };

    Vvveb.Gui.newPage = function() {
        if (cfg.addurl) {
            leaveTo(cfg.addurl);
        }
    };

    /**
     * Adapt the pages list after VvvebJS built it.
     */
    function tidyPagesList() {
        var style = document.createElement('style');
        style.textContent = '#filemanager .file-actions .duplicate{display:none!important}';
        document.head.appendChild(style);
        if (!cfg.addurl) {
            document.getElementById('new-file-btn')?.remove();
        }
        var header = document.querySelector('#filemanager .header .text-muted span');
        if (header) {
            header.textContent = str.pages;
        }
        document.querySelectorAll('#filemanager li.file').forEach(function(li) {
            var item = pageByName[li.dataset.page];
            if (!item) {
                return;
            }
            var view = li.querySelector('a.view');
            if (view) {
                view.setAttribute('href', item.viewurl);
            }
            if (!item.deleteurl) {
                li.querySelector('.delete')?.remove();
            }
            var edit = li.querySelector('.rename');
            if (edit) {
                edit.setAttribute('title', str.pagesettings);
            }
        });
    }

    /**
     * The css of the page as it is applied on the real page: inside the box of the page.
     * @param {string} css
     * @returns {string}
     */
    function wrapCss(css) {
        return css.trim() === '' ? '' : '.local-pg-' + pageinfo.shortname + '{' + css + '}';
    }

    function applyCssToCanvas() {
        var doc = window.FrameDocument;
        var style = doc && doc.getElementById('local-pg-page-css');
        if (style) {
            style.textContent = wrapCss(state.css);
        }
    }

    // A new canvas (after a layout change): put back what was being edited.
    document.querySelector('#iframe-wrapper > iframe').addEventListener('load', function() {
        setTimeout(function() {
            if (!Vvveb.Builder.frameBody) {
                return;
            }
            applyCssToCanvas();
            document.querySelector('.btn-preview-url')?.setAttribute('href', cfg.pageurl);
            if (state.restore) {
                var restore = state.restore;
                state.restore = null;
                Vvveb.Builder.frameBody.innerHTML = restore.html;
                Vvveb.Builder.frameBody.querySelectorAll('[data-local-pg-block]').forEach(function(node) {
                    Vvveb.localPgRenderBlock(node);
                });
                Vvveb.SectionList.loadSections();
                Vvveb.TreeList.loadComponents();
                state.forceDirty = state.forceDirty || restore.dirty;
            }
            if (isDirty()) {
                enableSave();
            }
        }, 0);
    });

    /**
     * Show the page in another layout, keeping the content being edited.
     * @param {string} layout
     */
    function changeLayout(layout) {
        if (layout === state.layout) {
            return;
        }
        state.restore = {html: getContent(), dirty: isDirty()};
        state.layout = layout;
        var url = new URL(cfg.canvasurl, window.location.href);
        url.searchParams.set('layout', layout);
        Vvveb.FileManager.pages.page.url = url.toString();
        Vvveb.FileManager.reloadCurrentPage();
    }

    /**
     * The controls of the top bar: layout and advanced editing.
     */
    function addTopControls() {
        if (!pageinfo.cansettings) {
            return;
        }
        var anchor = document.querySelector('#top-panel .local-pg-save-template')
            || document.querySelector('#top-panel .save-btn')?.closest('.btn-group');
        if (!anchor) {
            return;
        }

        var options = Object.keys(cfg.layouts).map(function(key) {
            return '<option value="' + esc(key) + '"' + (key === state.layout ? ' selected' : '') + '>'
                + esc(cfg.layouts[key]) + '</option>';
        }).join('');
        var select = document.createElement('select');
        select.id = 'local-pg-layout';
        select.className = 'form-select form-select-sm w-auto me-2 d-inline-block';
        select.title = str.layouthelp;
        select.setAttribute('aria-label', str.layout);
        select.innerHTML = options;
        select.addEventListener('change', function() {
            changeLayout(select.value);
        });

        var advanced = document.createElement('button');
        advanced.type = 'button';
        advanced.id = 'local-pg-advanced-btn';
        advanced.className = 'btn btn-outline-secondary btn-sm me-2';
        advanced.innerHTML = '<i class="la la-code"></i> ' + esc(str.advanced);
        advanced.addEventListener('click', openAdvanced);

        anchor.before(select);
        anchor.before(advanced);
    }

    var advancedModal = null;

    /**
     * The advanced editing dialog, hidden until the button is used.
     */
    function openAdvanced() {
        var element = document.getElementById('local-pg-advanced');
        if (!element) {
            element = document.createElement('div');
            element.className = 'modal fade';
            element.id = 'local-pg-advanced';
            element.tabIndex = -1;
            element.innerHTML = '<div class="modal-dialog modal-xl"><div class="modal-content">'
                + '<div class="modal-header"><h5 class="modal-title">' + esc(str.advanced) + '</h5>'
                + '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="' + esc(str.close) + '"></button>'
                + '</div><div class="modal-body">'
                + '<p class="text-muted small">' + esc(str.advancedhelp) + '</p>'
                + '<div class="mb-3"><label class="form-label" for="local-pg-advanced-css">' + esc(str.css) + '</label>'
                + '<textarea class="form-control font-monospace" dir="ltr" rows="10" id="local-pg-advanced-css"></textarea></div>'
                + '<div class="mb-3"><label class="form-label" for="local-pg-advanced-js">' + esc(str.js) + '</label>'
                + '<textarea class="form-control font-monospace" dir="ltr" rows="10" id="local-pg-advanced-js"></textarea></div>'
                + '</div><div class="modal-footer">'
                + '<button type="button" class="btn btn-primary" id="local-pg-advanced-apply">' + esc(str.save) + '</button>'
                + '</div></div></div>';
            document.body.appendChild(element);
            element.querySelector('#local-pg-advanced-apply').addEventListener('click', function() {
                state.css = element.querySelector('#local-pg-advanced-css').value;
                state.js = element.querySelector('#local-pg-advanced-js').value;
                applyCssToCanvas();
                if (isDirty()) {
                    enableSave();
                }
                advancedModal.hide();
            });
            advancedModal = new bootstrap.Modal(element);
        }
        element.querySelector('#local-pg-advanced-css').value = state.css;
        element.querySelector('#local-pg-advanced-js').value = state.js;
        advancedModal.show();
    }

    /**
     * The preview: the draft is rendered by the server in the real layout, as the page is shown.
     */
    Vvveb.Gui.preview = function() {
        var button = document.getElementById('preview-btn');
        button?.classList.remove('active');
        button?.setAttribute('aria-pressed', 'false');

        document.getElementById('local-pg-preview-modal')?.remove();
        var target = 'local-pg-editor-preview-' + Date.now();
        var element = document.createElement('div');
        element.className = 'modal fade';
        element.id = 'local-pg-preview-modal';
        element.tabIndex = -1;
        element.innerHTML = '<div class="modal-dialog modal-fullscreen"><div class="modal-content">'
            + '<div class="modal-header py-2"><h5 class="modal-title">' + esc(str.preview) + '</h5>'
            + '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="' + esc(str.close) + '"></button>'
            + '</div><div class="modal-body p-0"><iframe name="' + target + '" title="' + esc(str.preview)
            + '" class="local-pg-editor-preview-frame" style="width:100%;height:100%;border:0"></iframe></div>'
            + '</div></div>';
        document.body.appendChild(element);
        var modal = new bootstrap.Modal(element);
        element.addEventListener('hidden.bs.modal', function() {
            element.remove();
        });
        modal.show();

        var params = {
            id: cfg.pageid,
            lang: cfg.lang,
            shortname: pageinfo.shortname,
            header: pageinfo.header,
            content: getContent(),
            contentformat: 1,
            layout: state.layout,
            css: state.css,
            js: state.js,
            sesskey: cfg.sesskey,
        };
        var form = document.createElement('form');
        form.method = 'post';
        form.action = cfg.previewurl;
        form.target = target;
        form.hidden = true;
        Object.keys(params).forEach(function(name) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = params[name] === null || params[name] === undefined ? '' : params[name];
            form.appendChild(input);
        });
        document.body.appendChild(form);
        form.submit();
        form.remove();
    };

    // The warning of the browser when the window is closed with changes that are not saved.
    window.addEventListener('beforeunload', function(event) {
        if (!state.leaving && isDirty()) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    Vvveb.localPgPage = {
        getPages: getPages,
        getSettings: getSettings,
        saved: markSaved,
        isDirty: isDirty,
        /**
         * Called once VvvebJS is initialised.
         * @param {Function} contentGetter returns the clean HTML of the content
         */
        init: function(contentGetter) {
            getContent = contentGetter;
            tidyPagesList();
            addTopControls();
            // The "View page" button of the top bar is the real page, not the canvas.
            document.querySelector('.btn-preview-url')?.setAttribute('href', cfg.pageurl);
        },
    };
})(localPgEditor);
