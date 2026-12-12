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
 * Templates of local_pg in the visual editor.
 *
 * - Built-in and saved pages and sections are listed in the sections panel, blocks in the blocks panel.
 * - The Moodle blocks of an inserted template are rendered by the server.
 * - "Save as reusable" of VvvebJS and the "Save as template" button save templates with
 *   the web service local_pg_save_template, without the rendered blocks and editor helpers.
 *
 * Loaded before local_pg.js, which provides Vvveb.localPgClean and Vvveb.localPgGetContent.
 *
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* global Vvveb, bootstrap, displayToast, localPgEditor */
(function(cfg) {
    'use strict';

    var str = cfg.strings;

    /**
     * Render the Moodle blocks inside an inserted node.
     * @param {HTMLElement} node
     * @returns {HTMLElement}
     */
    function renderBlocks(node) {
        var blocks = Array.from(node.querySelectorAll('[data-local-pg-block]'));
        if (node.matches && node.matches('[data-local-pg-block]')) {
            blocks.push(node);
        }
        blocks.forEach(function(block) {
            Vvveb.localPgRenderBlock(block);
        });
        return node;
    }

    /**
     * A preview image with the name and type: the lists of VvvebJS show images, names only on hover.
     * @param {Object} template
     * @returns {string} a data url
     */
    function preview(template) {
        var escape = function(text) {
            return String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        };
        var name = template.name.length > 28 ? template.name.substring(0, 27) + '…' : template.name;
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="90" viewBox="0 0 300 90">'
            + '<rect width="300" height="90" rx="8" fill="#f1f3f5" stroke="#ced4da"/>'
            + '<text x="150" y="42" font-family="sans-serif" font-size="20" font-weight="bold" fill="#212529"'
            + ' text-anchor="middle" direction="' + (cfg.dir === 'rtl' ? 'rtl' : 'ltr') + '">' + escape(name) + '</text>'
            + '<text x="150" y="68" font-family="sans-serif" font-size="14" fill="#6c757d" text-anchor="middle">'
            + escape(str['templatetype_' + template.type]) + '</text></svg>';
        return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
    }

    /**
     * Add a template to the panels of VvvebJS.
     * @param {Object} template id, type, name, html and builtin
     */
    function register(template) {
        var key = 'local_pg_template/' + template.id;
        var group = template.builtin ? str.templatebuiltin : str.savedtemplates;
        var data = {
            name: template.name,
            image: preview(template),
            // Pages have many sections, VvvebJS inserts one element.
            html: template.type === 'page' ? '<div class="local-pg-template">' + template.html + '</div>' : template.html,
            afterDrop: renderBlocks,
        };
        var store = template.type === 'block' ? Vvveb.Blocks : Vvveb.Sections;
        var groups = template.type === 'block' ? Vvveb.BlocksGroup : Vvveb.SectionsGroup;
        store.add(key, data);
        groups[group] = groups[group] || [];
        if (groups[group].indexOf(key) === -1) {
            groups[group].push(key);
        }
    }

    (cfg.templates || []).forEach(register);

    if (!cfg.canmanagetemplates) {
        document.getElementById('save-reusable-btn')?.remove();
        return;
    }

    /**
     * The dialog asking for the template name and type.
     * @returns {HTMLElement}
     */
    function getDialog() {
        var dialog = document.getElementById('local-pg-template-dialog');
        if (dialog) {
            return dialog;
        }
        var option = function(type) {
            return '<option value="' + type + '">' + str['templatetype_' + type] + '</option>';
        };
        dialog = document.createElement('div');
        dialog.id = 'local-pg-template-dialog';
        dialog.className = 'modal fade';
        dialog.tabIndex = -1;
        dialog.setAttribute('aria-labelledby', 'local-pg-template-title');
        dialog.innerHTML = '<div class="modal-dialog"><form class="modal-content">'
            + '<div class="modal-header"><h5 class="modal-title" id="local-pg-template-title"></h5>'
            + '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label=""></button></div>'
            + '<div class="modal-body">'
            + '<label class="form-label" for="local-pg-template-name"></label>'
            + '<input class="form-control mb-3" id="local-pg-template-name" name="name" maxlength="255" required>'
            + '<label class="form-label" for="local-pg-template-type"></label>'
            + '<select class="form-select" id="local-pg-template-type" name="type">'
            + option('section') + option('block') + option('page') + '</select>'
            + '<div class="form-text mt-2"></div>'
            + '</div>'
            + '<div class="modal-footer"><button type="submit" class="btn btn-primary"></button></div>'
            + '</form></div>';
        dialog.querySelector('.modal-title').textContent = str.saveastemplate;
        dialog.querySelector('.btn-close').setAttribute('aria-label', str.close);
        dialog.querySelector('[for=local-pg-template-name]').textContent = str.templatename;
        dialog.querySelector('[for=local-pg-template-type]').textContent = str.templatetype;
        dialog.querySelector('.form-text').textContent = str.templatereplace;
        dialog.querySelector('[type=submit]').textContent = str.save;
        document.body.appendChild(dialog);

        dialog.querySelector('form').addEventListener('submit', function(event) {
            event.preventDefault();
            var type = dialog.querySelector('[name=type]').value;
            var content;
            if (type === 'page' || !dialog.node) {
                content = Vvveb.localPgGetContent();
            } else {
                var clone = dialog.node.cloneNode(true);
                Vvveb.localPgClean(clone);
                content = clone.outerHTML;
            }
            save(dialog.querySelector('[name=name]').value, type, content).then(function() {
                bootstrap.Modal.getOrCreateInstance(dialog).hide();
            });
        });
        return dialog;
    }

    /**
     * Ask for the name and type, then save.
     * @param {HTMLElement|null} node the element to save, null for the whole page
     */
    function open(node) {
        var dialog = getDialog();
        dialog.node = node;
        var type = dialog.querySelector('[name=type]');
        type.value = !node ? 'page' : (/^(section|header|footer)$/i.test(node.tagName) ? 'section' : 'block');
        type.querySelectorAll('option').forEach(function(opt) {
            opt.disabled = !node && opt.value !== 'page';
        });
        dialog.querySelector('[name=name]').value = '';
        bootstrap.Modal.getOrCreateInstance(dialog).show();
        dialog.addEventListener('shown.bs.modal', function() {
            dialog.querySelector('[name=name]').focus();
        }, {once: true});
    }

    /**
     * Save a template with the web service.
     * @param {string} name
     * @param {string} type
     * @param {string} content
     * @returns {Promise}
     */
    function save(name, type, content) {
        var url = cfg.wwwroot + '/lib/ajax/service.php?sesskey=' + encodeURIComponent(cfg.sesskey)
            + '&info=local_pg_save_template';
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify([{
                index: 0,
                methodname: 'local_pg_save_template',
                args: {name: name, type: type, content: content},
            }]),
        }).then(function(response) {
            return response.json();
        }).then(function(result) {
            if (result.error || !result[0] || result[0].error) {
                var exception = result.exception || (result[0] && result[0].exception) || {};
                throw new Error(exception.message || str.savefailed);
            }
            register(result[0].data);
            Vvveb.Builder.loadSectionGroups();
            Vvveb.Builder.loadBlockGroups();
            document.body.dataset.localPgTemplateSaved = result[0].data.id;
            displayToast('success', str.saveastemplate, str.templatesaved);
        }).catch(function(error) {
            var message = document.createElement('span');
            message.textContent = error.message;
            displayToast('danger', str.saveastemplate, message.innerHTML);
            throw error;
        });
    }

    // Replace the prompt() of VvvebJS: stop the click before it reaches the button.
    document.addEventListener('click', function(event) {
        if (event.target.closest && event.target.closest('#save-reusable-btn')) {
            event.preventDefault();
            event.stopPropagation();
            open(Vvveb.Builder.selectedEl);
        }
    }, true);

    // The whole page.
    var group = document.querySelector('#top-panel .save-btn')?.closest('.btn-group');
    if (group) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-outline-secondary btn-sm me-2 local-pg-save-template';
        button.textContent = str.saveastemplate;
        button.addEventListener('click', function() {
            open(null);
        });
        group.before(button);
    }

    Vvveb.localPgSaveTemplate = save;
})(localPgEditor);
