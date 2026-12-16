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
 * SEO panel of the page editor: the meta data of the page, a live score from the
 * analyzer of theme_seo, a search result preview and a social share preview.
 *
 * The meta data is saved with the content by local_pg.js.
 *
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* global Vvveb, bootstrap, localPgEditor */
(function(cfg) {
    'use strict';

    var str = cfg.strings;
    var meta = Object.assign({title: '', description: '', keywords: '', image: ''}, cfg.meta || {});
    /** The fields changed by the author since the last save. */
    var changed = {};
    var modal = null;
    var timer = null;
    /** The number of analyses requested. */
    var requests = 0;
    var getContent = function() {
        return '';
    };

    /**
     * Escape a text for html.
     * @param {string} text
     * @returns {string}
     */
    function esc(text) {
        var div = document.createElement('div');
        div.textContent = text === undefined || text === null ? '' : String(text);
        return div.innerHTML;
    }

    /**
     * Cut a text to a length like search engines do.
     * @param {string} text
     * @param {number} length
     * @returns {string}
     */
    function cut(text, length) {
        text = (text || '').replace(/\s+/g, ' ').trim();
        return text.length > length ? text.slice(0, length - 1).trim() + '…' : text;
    }

    /**
     * Call a web service.
     * @param {string} method
     * @param {Object} args
     * @returns {Promise}
     */
    function call(method, args) {
        var url = cfg.wwwroot + '/lib/ajax/service.php?sesskey=' + encodeURIComponent(cfg.sesskey) + '&info=' + method;
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify([{index: 0, methodname: method, args: args}]),
        }).then(function(response) {
            return response.json();
        }).then(function(result) {
            if (result.error || !result[0] || result[0].error) {
                var exception = result.exception || (result[0] && result[0].exception) || {};
                throw new Error(exception.message || 'Error');
            }
            return result[0].data;
        });
    }

    var levels = {good: 'success', average: 'warning', poor: 'danger'};
    var statuses = {good: ['success', 'la-check-circle'], warning: ['warning', 'la-exclamation-circle'],
        problem: ['danger', 'la-times-circle'], info: ['info', 'la-info-circle']};

    /**
     * The html of the panel.
     * @returns {string}
     */
    function template() {
        var host = cfg.pageurl.replace(/^https?:\/\//, '').replace(/\/+$/, '').replace(/\//g, ' › ');
        return '<div class="modal fade" id="local-pg-seo" tabindex="-1" aria-labelledby="local-pg-seo-title" aria-hidden="true">'
            + '<div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">'
            + '<div class="modal-header"><h5 class="modal-title" id="local-pg-seo-title">' + esc(str.seo) + '</h5>'
            + '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="' + esc(str.close) + '"></button></div>'
            + '<div class="modal-body"><div class="row g-4">'
            + '<div class="col-lg-6">'
            + '<div class="mb-3"><label class="form-label" for="local-pg-meta-title">' + esc(str.metatitle) + '</label>'
            + '<input type="text" class="form-control" id="local-pg-meta-title" data-meta="title" maxlength="255">'
            + '<div class="form-text" data-count="title"></div></div>'
            + '<div class="mb-3"><label class="form-label" for="local-pg-meta-description">' + esc(str.metadescription) + '</label>'
            + '<textarea class="form-control" id="local-pg-meta-description" data-meta="description" rows="3"></textarea>'
            + '<div class="form-text" data-count="description"></div></div>'
            + '<div class="mb-3"><label class="form-label" for="local-pg-meta-keywords">' + esc(str.metakeywords) + '</label>'
            + '<input type="text" class="form-control" id="local-pg-meta-keywords" data-meta="keywords">'
            + '<div class="form-text">' + esc(str.metakeywordshelp) + '</div></div>'
            + '<div class="mb-3"><label class="form-label" for="local-pg-meta-image">' + esc(str.metaimage) + '</label>'
            + '<input type="url" class="form-control" id="local-pg-meta-image" data-meta="image" list="local-pg-meta-images">'
            + '<datalist id="local-pg-meta-images"></datalist>'
            + '<div class="form-text">' + esc(str.metaimagehelp) + '</div></div>'
            + '<h6 class="mt-4">' + esc(str.serppreview) + '</h6>'
            + '<div class="border rounded p-3 bg-white text-start" dir="' + esc(cfg.dir) + '" id="local-pg-serp">'
            + '<div class="small text-success text-truncate">' + esc(host) + '</div>'
            + '<div class="fs-5 text-primary text-truncate" data-preview="title"></div>'
            + '<div class="small text-body-secondary" data-preview="description"></div></div>'
            + '<h6 class="mt-4">' + esc(str.socialpreview) + '</h6>'
            + '<div class="card overflow-hidden" style="max-width: 420px;" dir="' + esc(cfg.dir) + '" id="local-pg-social">'
            + '<div class="bg-body-tertiary d-flex align-items-center justify-content-center" style="aspect-ratio: 1.91 / 1;">'
            + '<img alt="" class="w-100 h-100 object-fit-cover d-none" data-preview="image">'
            + '<span class="text-body-secondary small" data-preview="noimage">' + esc(str.noimage) + '</span></div>'
            + '<div class="card-body py-2"><div class="small text-uppercase text-body-secondary">'
            + esc(cfg.pageurl.replace(/^https?:\/\//, '').split('/')[0]) + '</div>'
            + '<div class="fw-semibold text-truncate" data-preview="socialtitle"></div>'
            + '<div class="small text-body-secondary text-truncate" data-preview="socialdescription"></div></div></div>'
            + '</div>'
            + '<div class="col-lg-6">'
            + '<div class="d-flex align-items-center gap-3 mb-3">'
            + '<div class="display-6 fw-bold" id="local-pg-seo-score" aria-live="polite">–</div>'
            + '<div><div class="fw-semibold">' + esc(str.seoscore) + '</div>'
            + '<div class="small text-body-secondary" id="local-pg-seo-summary"></div></div>'
            + '<button type="button" class="btn btn-outline-primary btn-sm ms-auto" id="local-pg-seo-analyse">'
            + esc(str.analyse) + '</button></div>'
            + '<ul class="list-unstyled mb-0" id="local-pg-seo-results"></ul>'
            + '</div></div></div>'
            + '<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">'
            + esc(str.close) + '</button></div>'
            + '</div></div></div>';
    }

    /**
     * Update the counters and previews.
     */
    function updatePreviews() {
        var root = document.getElementById('local-pg-seo');
        var title = meta.title || cfg.title;
        var fulltitle = title + (cfg.sitename ? ' | ' + cfg.sitename : '');
        var description = meta.description || cut((Vvveb.Builder.frameBody && Vvveb.Builder.frameBody.innerText) || '', 160);

        root.querySelector('[data-count="title"]').textContent = str.characters.replace('{$a}', fulltitle.length)
            + ' · ' + str.titlerange;
        root.querySelector('[data-count="description"]').textContent =
            str.characters.replace('{$a}', (meta.description || '').length) + ' · ' + str.descriptionrange;
        root.querySelector('[data-preview="title"]').textContent = cut(fulltitle, 60);
        root.querySelector('[data-preview="description"]').textContent = cut(description, 160);
        root.querySelector('[data-preview="socialtitle"]').textContent = title;
        root.querySelector('[data-preview="socialdescription"]').textContent = description;

        var image = root.querySelector('[data-preview="image"]');
        var noimage = root.querySelector('[data-preview="noimage"]');
        if (meta.image) {
            image.src = meta.image;
            image.classList.remove('d-none');
            noimage.classList.add('d-none');
        } else {
            image.removeAttribute('src');
            image.classList.add('d-none');
            noimage.classList.remove('d-none');
        }
    }

    /**
     * Show the score on the panel and the toolbar button.
     * @param {Object} data result of local_pg_analyse_draft
     */
    function showScore(data) {
        var badge = document.querySelector('#local-pg-seo-btn .badge');
        var score = document.getElementById('local-pg-seo-score');
        var list = document.getElementById('local-pg-seo-results');
        var level = levels[data.scorelevel] || 'secondary';

        badge.textContent = data.score;
        badge.className = 'badge ms-1 text-bg-' + level;
        score.textContent = data.score;
        score.className = 'display-6 fw-bold text-' + level;
        document.getElementById('local-pg-seo-summary').textContent =
            str.wordcount.replace('{$a}', data.wordcount) + (data.keyword ? ' · ' + str.focuskeyword + ': ' + data.keyword : '');

        // The results by group, each with its score.
        var groups = (data.scores && data.scores.length) ? data.scores : [{group: 'seo', hasscore: true, score: data.score,
            scorelevel: data.scorelevel}];
        list.innerHTML = groups.map(function(group) {
            var items = data.results.filter(function(result) {
                return (result.group || 'seo') === group.group;
            });
            if (!items.length) {
                return '';
            }
            var groupLevel = levels[group.scorelevel] || 'secondary';
            return '<li class="d-flex align-items-center gap-2 mt-3 mb-1 fw-semibold" data-group="' + esc(group.group) + '">'
                + '<span>' + esc(str['seogroup_' + group.group] || group.group) + '</span>'
                + (group.hasscore ? '<span class="badge text-bg-' + groupLevel + '" data-region="group-score">' + group.score
                    + '</span>' : '') + '</li>'
                + items.map(function(result) {
                    var status = statuses[result.status] || statuses.info;
                    return '<li class="d-flex gap-2 py-1 border-bottom" data-check="' + esc(result.check) + '" data-status="'
                        + esc(result.status) + '"><i class="la ' + status[1] + ' la-lg text-' + status[0]
                        + '" aria-hidden="true"></i><span>' + esc(result.text) + '</span></li>';
                }).join('');
        }).join('');
        document.body.dataset.localPgSeoScore = String(data.score);
    }

    /**
     * Analyse the current draft.
     * @returns {Promise}
     */
    function analyse() {
        if (!cfg.seoavailable || !Vvveb.Builder.frameBody) {
            // The canvas is not loaded yet: its load event analyses the page.
            return Promise.resolve();
        }
        clearTimeout(timer);
        // Only the answer to the last request is shown, an older one may come later.
        var request = ++requests;
        return call('local_pg_analyse_draft', {
            pageid: cfg.pageid,
            lang: cfg.lang,
            content: getContent(),
            title: meta.title || cfg.title,
            description: meta.description,
            keywords: meta.keywords,
        }).then(function(result) {
            if (request === requests) {
                showScore(result);
            }
        }).catch(function(error) {
            if (request === requests) {
                document.getElementById('local-pg-seo-summary').textContent = error.message;
            }
        });
    }

    /**
     * Analyse after a pause in the changes.
     */
    function schedule() {
        clearTimeout(timer);
        timer = setTimeout(analyse, 800);
    }

    /**
     * Mark the page as changed so it can be saved.
     */
    function markDirty() {
        document.querySelectorAll('#top-panel .save-btn').forEach(function(btn) {
            btn.removeAttribute('disabled');
        });
    }

    /**
     * Fill the list of page images for the share image.
     */
    function loadImages() {
        fetch(cfg.scanurl, {credentials: 'same-origin'}).then(function(response) {
            return response.json();
        }).then(function(tree) {
            var list = document.getElementById('local-pg-meta-images');
            list.innerHTML = (tree.items || []).filter(function(item) {
                return /\.(png|jpe?g|gif|webp|svg)$/i.test(item.name);
            }).map(function(item) {
                return '<option value="' + esc(cfg.mediapath + item.path) + '">' + esc(item.name) + '</option>';
            }).join('');
        }).catch(function() {
            return;
        });
    }

    /**
     * Set up the panel and its toolbar button.
     * @param {Function} contentGetter returns the html of the content
     */
    function init(contentGetter) {
        getContent = contentGetter;
        document.body.insertAdjacentHTML('beforeend', template());
        var root = document.getElementById('local-pg-seo');

        root.querySelectorAll('[data-meta]').forEach(function(input) {
            input.value = meta[input.dataset.meta] || '';
            input.addEventListener('input', function() {
                meta[input.dataset.meta] = input.value;
                changed[input.dataset.meta] = true;
                markDirty();
                updatePreviews();
                schedule();
            });
        });
        document.getElementById('local-pg-seo-analyse').addEventListener('click', analyse);
        root.addEventListener('show.bs.modal', function() {
            updatePreviews();
            loadImages();
            analyse();
        });

        // The toolbar button, before the save button.
        var savegroup = document.querySelector('#top-panel .save-btn').closest('.btn-group.me-2');
        savegroup.insertAdjacentHTML('beforebegin', '<div class="btn-group me-2" role="group">'
            + '<button type="button" class="btn btn-light btn-sm" id="local-pg-seo-btn" title="' + esc(str.seo) + '">'
            + '<i class="la la-search"></i> ' + esc(str.seo) + ' <span class="badge ms-1 text-bg-secondary">–</span>'
            + '</button></div>');
        document.getElementById('local-pg-seo-btn').addEventListener('click', function() {
            modal = modal || new bootstrap.Modal(root);
            modal.show();
        });

        // Keep the score of the toolbar up to date with the content.
        var frame = document.querySelector('#iframe-wrapper > iframe');
        frame.addEventListener('load', function() {
            setTimeout(function() {
                if (Vvveb.Builder.frameBody) {
                    Vvveb.Builder.frameBody.addEventListener('vvveb.undo.add', schedule);
                    Vvveb.Builder.frameBody.addEventListener('vvveb.undo.restore', schedule);
                    schedule();
                }
            }, 0);
        });
    }

    Vvveb.localPgSeo = {
        init: init,
        analyse: analyse,
        /**
         * The meta data to save, or null when unchanged.
         * @returns {Object|null}
         */
        getChanges: function() {
            var fields = Object.keys(changed);
            if (!fields.length) {
                return null;
            }
            var data = {};
            fields.forEach(function(field) {
                data[field] = meta[field];
            });
            return data;
        },
        saved: function() {
            changed = {};
        },
    };
})(localPgEditor);
