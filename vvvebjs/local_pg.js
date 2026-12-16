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
 * Glue between VvvebJS and local_pg: loads the page canvas, keeps editing inside
 * the content wrapper and saves through the local_pg_save_content web service.
 *
 * Not an AMD module: VvvebJS is a set of global scripts loaded by design.php.
 *
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* global Vvveb, displayToast, localPgEditor */
(function(cfg) {
    'use strict';

    Vvveb.Builder.rootSelector = '#local-pg-editable';
    Vvveb.themeBaseUrl = '';

    // Only our component groups, Moodle blocks first.
    var groups = {};
    ['Moodle', 'Bootstrap 5', 'Base'].forEach(function(group) {
        if (Vvveb.ComponentsGroup[group]) {
            groups[group] = Vvveb.ComponentsGroup[group];
        }
    });
    Vvveb.ComponentsGroup = groups;

    // The style properties of VvvebJS write a stylesheet in the canvas head that is not saved,
    // the Bootstrap class properties of local_pg_components.js replace them.
    Object.values(Vvveb.Components._components).forEach(function(component) {
        if (Array.isArray(component.properties)) {
            component.properties = component.properties.filter(function(property) {
                return property.section !== 'style' || String(property.key).indexOf('localpg_') === 0;
            });
        }
    });

    /**
     * The HTML of the content wrapper, without the editor helpers.
     * @returns {string}
     */
    function getContent() {
        if (Vvveb.WysiwygEditor.isActive) {
            Vvveb.WysiwygEditor.destroy(Vvveb.Builder.texteditEl);
        }
        var root = Vvveb.Builder.frameBody.cloneNode(true);
        clean(root);
        return root.innerHTML.trim();
    }

    /**
     * Remove what the editor adds from a copy of the content: helpers, rendered blocks, attributes.
     * @param {HTMLElement} root
     * @returns {HTMLElement}
     */
    function clean(root) {
        root.querySelectorAll('[data-vvveb-helpers], #vvvebjs-new-section, #dragElement-clone').forEach(function(el) {
            el.remove();
        });
        // The green line shown while an element is dragged must never be saved.
        root.querySelectorAll('[style*="limegreen"]').forEach(function(el) {
            if (el.childElementCount === 0 && el.textContent.trim() === '') {
                el.remove();
            }
        });
        // Blocks are rendered by the server, only their placeholder is stored.
        var elements = [root].concat(Array.from(root.querySelectorAll('*')));
        elements.forEach(function(el) {
            if (el.hasAttribute('data-local-pg-block')) {
                el.innerHTML = '';
            }
        });
        // The root too: a saved section is cleaned as a single element.
        elements.forEach(function(el) {
            Array.from(el.attributes).forEach(function(attr) {
                if (attr.name === 'contenteditable' || attr.name === 'spellcheckker' || attr.name.indexOf('data-vvveb-') === 0) {
                    el.removeAttribute(attr.name);
                }
            });
            // Ids added by Moodle's YUI in the canvas.
            if (/^yui_/.test(el.id)) {
                el.removeAttribute('id');
            }
            el.classList.remove('vvveb-hidden', 'is-dragged');
            if (el.getAttribute('class') === '') {
                el.removeAttribute('class');
            }
        });
        return root;
    }
    Vvveb.localPgClean = clean;
    Vvveb.localPgGetContent = getContent;

    /**
     * Save the content.
     * @param {Event} event
     * @param {string} saveUrl unused, the web service is always used
     * @param {HTMLElement} saveBtn
     * @returns {Promise}
     */
    function save(event, saveUrl, saveBtn) {
        var btn = saveBtn || document.querySelector('#top-panel .save-btn');
        btn.querySelector('.loading')?.classList.remove('d-none');
        btn.querySelector('.button-text')?.classList.add('d-none');
        var done = function() {
            btn.querySelector('.loading')?.classList.add('d-none');
            btn.querySelector('.button-text')?.classList.remove('d-none');
        };

        var url = cfg.wwwroot + '/lib/ajax/service.php?sesskey=' + encodeURIComponent(cfg.sesskey)
            + '&info=local_pg_save_content';
        var args = {pageid: cfg.pageid, lang: cfg.lang, content: getContent()};
        var meta = Vvveb.localPgSeo ? Vvveb.localPgSeo.getChanges() : null;
        if (meta) {
            args.meta = meta;
        }
        var settings = Vvveb.localPgPage.getSettings();
        if (settings) {
            args.settings = settings;
        }
        var request = [{
            index: 0,
            methodname: 'local_pg_save_content',
            args: args,
        }];

        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(request),
        }).then(function(response) {
            return response.json();
        }).then(function(result) {
            if (result.error || !result[0] || result[0].error) {
                var exception = result.exception || (result[0] && result[0].exception) || {};
                throw new Error(exception.message || cfg.strings.savefailed);
            }
            done();
            if (Vvveb.localPgSeo) {
                Vvveb.localPgSeo.saved();
            }
            Vvveb.Undo.reset();
            Vvveb.localPgPage.saved();
            document.querySelectorAll('#top-panel .save-btn').forEach(function(el) {
                el.setAttribute('disabled', 'true');
            });
            document.body.dataset.localPgSaved = '1';
            displayToast('bg-success', cfg.strings.save, cfg.strings.saved);
        }).catch(function(error) {
            done();
            displayToast('bg-danger', cfg.strings.save, error.message || cfg.strings.savefailed);
        });
    }

    Vvveb.Gui.saveAjax = save;

    // The code editor shows and changes only the content, not the whole canvas page.
    var codeTimer = null;
    Vvveb.CodeEditor.init = function() {
        var editor = this;
        this.textarea = document.querySelector('#vvveb-code-editor textarea');
        this.textarea.value = getContent();
        if (!this.listening) {
            this.listening = true;
            this.textarea.addEventListener('keyup', function() {
                clearTimeout(codeTimer);
                codeTimer = setTimeout(function() {
                    var body = Vvveb.Builder.frameBody;
                    var old = body.innerHTML;
                    body.innerHTML = editor.textarea.value;
                    body.querySelectorAll('[data-local-pg-block]').forEach(function(node) {
                        Vvveb.localPgRenderBlock(node);
                    });
                    Vvveb.Undo.addMutation({type: 'characterData', target: body, oldValue: old, newValue: body.innerHTML});
                }, 1000);
            });
            document.querySelector('#iframe-wrapper > iframe').addEventListener('load', function() {
                setTimeout(function() {
                    Vvveb.Builder.frameBody?.addEventListener('vvveb.undo.add', function() {
                        Vvveb.CodeEditor.setValue();
                    });
                    Vvveb.Builder.frameBody?.addEventListener('vvveb.undo.restore', function() {
                        Vvveb.CodeEditor.setValue();
                    });
                }, 0);
            });
        }
        this.isActive = true;
    };
    Vvveb.CodeEditor.setValue = function() {
        if (this.isActive && this.textarea && document.activeElement !== this.textarea) {
            this.textarea.value = getContent();
        }
    };

    var pages = Vvveb.localPgPage.getPages();

    // VvvebJS listens to the iframe load first, so the canvas is set up when this runs.
    document.querySelector('#iframe-wrapper > iframe').addEventListener('load', function() {
        setTimeout(function() {
            if (Vvveb.Builder.frameBody) {
                // Undo and redo can change the parameters of blocks: show them again.
                Vvveb.Builder.frameBody.addEventListener('vvveb.undo.restore', function() {
                    Vvveb.Builder.frameBody.querySelectorAll('[data-local-pg-block]').forEach(function(node) {
                        Vvveb.localPgRenderBlock(node);
                    });
                });
                document.body.dataset.localPgReady = '1';
            }
        }, 0);
    });

    Vvveb.Builder.init(cfg.canvasurl, function() {
        return;
    });
    Vvveb.Gui.init();
    Vvveb.FileManager.init();
    Vvveb.SectionList.init();
    Vvveb.TreeList.init();
    Vvveb.Breadcrumb.init();
    Vvveb.CssEditor.init();
    Vvveb.FileManager.addPages(pages);
    Vvveb.FileManager.loadPage('page');
    Vvveb.localPgPage.init(getContent);
    Vvveb.Gui.toggleRightColumn(false);
    if (Vvveb.localPgSeo) {
        Vvveb.localPgSeo.init(getContent);
    }
})(localPgEditor);
