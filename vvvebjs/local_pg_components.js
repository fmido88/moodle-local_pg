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
 * local_pg components for VvvebJS.
 *
 * - Bootstrap utility classes for every element, in the Style tab: the style tab of VvvebJS
 *   writes a stylesheet in the canvas head that is not part of the saved content, so its
 *   properties are replaced by these class based ones (theme colours, responsive breakpoints).
 * - The Moodle blocks, placeholders filled by the server (see \local_pg\blocks\manager).
 *
 * Loaded after components-common.js and before the other component files, so every
 * component extending _base gets the utility properties.
 *
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* global Vvveb, SelectInput, NumberInput, RangeInput, SectionInput, style_section, base_sort, localPgEditor */
/* eslint-disable no-global-assign */
(function(cfg) {
    'use strict';

    var str = cfg.strings;

    /** The breakpoint the responsive utilities apply to, '' for all sizes. */
    var breakpoint = '';

    /**
     * The infix of the current breakpoint, like "-md".
     * @returns {string}
     */
    function infix() {
        return breakpoint ? '-' + breakpoint : '';
    }

    /**
     * Record a class change for undo.
     * @param {HTMLElement} node
     * @param {string} oldValue
     */
    function recordClass(node, oldValue) {
        Vvveb.Undo.addMutation({
            type: 'attributes',
            target: node,
            attributeName: 'class',
            oldValue: oldValue,
            newValue: node.getAttribute('class'),
        });
    }

    /**
     * Replace the classes of a family, like all p-* of the current breakpoint, by one value.
     * @param {HTMLElement} node
     * @param {string[]} all the classes of the family
     * @param {string} value the new classes separated by spaces, '' to remove them
     * @returns {HTMLElement}
     */
    function setClasses(node, all, value) {
        var old = node.getAttribute('class') || '';
        all.forEach(function(cls) {
            node.classList.remove(cls);
        });
        if (value) {
            node.classList.add.apply(node.classList, value.split(' ').filter(Boolean));
        }
        if (node.getAttribute('class') === '') {
            node.removeAttribute('class');
        }
        recordClass(node, old);
        return node;
    }

    /**
     * A select of classes.
     * @param {string} name
     * @param {string} key
     * @param {Array} options [[classes, text]], the classes may hold "{bp}" replaced by the breakpoint infix
     * @param {boolean} responsive whether the classes depend on the breakpoint
     * @returns {Object}
     */
    function classSelect(name, key, options, responsive) {
        var classes = function(value) {
            return value.replace(/\{bp\}/g, responsive ? infix() : '');
        };
        var all = function() {
            var list = [];
            options.forEach(function(option) {
                list.push.apply(list, classes(option[0]).split(' ').filter(Boolean));
            });
            return list;
        };
        return {
            name: name,
            key: 'localpg_' + key,
            section: style_section,
            sort: base_sort++,
            col: 6,
            inline: false,
            inputtype: SelectInput,
            data: {
                options: options.map(function(option) {
                    return {value: option[0], text: option[1]};
                }),
            },
            init: function(node) {
                // The option with the most classes all present, so "d-none d-md-block" wins over "d-none".
                var found = '';
                var size = 0;
                options.forEach(function(option) {
                    var list = classes(option[0]).split(' ').filter(Boolean);
                    if (list.length > size && list.every(function(cls) {
                        return node.classList.contains(cls);
                    })) {
                        found = option[0];
                        size = list.length;
                    }
                });
                return found;
            },
            onChange: function(node, value) {
                return setClasses(node, all(), classes(value));
            },
        };
    }

    /**
     * A slider of a spacing utility, 0 to 5, for the current breakpoint.
     * @param {string} name
     * @param {string} prefix like "p", "px", "mt"
     * @returns {Object}
     */
    function spacingSlider(name, prefix) {
        var family = function() {
            var list = [];
            for (var i = 0; i <= 5; i++) {
                list.push(prefix + infix() + '-' + i);
            }
            return list;
        };
        return {
            name: name,
            key: 'localpg_' + prefix,
            section: style_section,
            sort: base_sort++,
            col: 6,
            inline: false,
            inputtype: RangeInput,
            data: {min: 0, max: 5, step: 1},
            init: function(node) {
                var value = '';
                family().forEach(function(cls, i) {
                    if (node.classList.contains(cls)) {
                        value = i;
                    }
                });
                return value;
            },
            onChange: function(node, value) {
                var size = parseInt(value, 10);
                return setClasses(node, family(), isNaN(size) ? '' : prefix + infix() + '-' + Math.min(5, Math.max(0, size)));
            },
        };
    }

    var colours = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark'];
    var colourOptions = function(prefix, extra) {
        return [['', str.default]].concat(colours.map(function(colour) {
            return [prefix + colour, colour.charAt(0).toUpperCase() + colour.slice(1)];
        })).concat(extra || []);
    };

    Vvveb.Components.extend('_base', '_base', {
        properties: [
            {
                key: 'localpg_bootstrap_header',
                inputtype: SectionInput,
                name: false,
                sort: base_sort++,
                section: style_section,
                data: {header: str.bootstrap},
            },
            {
                name: str.breakpoint,
                key: 'localpg_breakpoint',
                section: style_section,
                sort: base_sort++,
                col: 12,
                inline: false,
                inputtype: SelectInput,
                data: {
                    options: [
                        {value: '', text: str.allsizes},
                        {value: 'sm', text: '≥ 576px (sm)'},
                        {value: 'md', text: '≥ 768px (md)'},
                        {value: 'lg', text: '≥ 992px (lg)'},
                        {value: 'xl', text: '≥ 1200px (xl)'},
                    ],
                },
                init: function() {
                    return breakpoint;
                },
                onChange: function(node, value) {
                    breakpoint = value;
                    // Show the values of the chosen breakpoint.
                    setTimeout(function() {
                        Vvveb.Builder.selectNode(node);
                        Vvveb.Builder.loadNodeComponent(node);
                    }, 0);
                    return node;
                },
            },
            spacingSlider(str.padding, 'p'),
            spacingSlider(str.paddingx, 'px'),
            spacingSlider(str.paddingy, 'py'),
            spacingSlider(str.margintop, 'mt'),
            spacingSlider(str.marginbottom, 'mb'),
            classSelect(str.display, 'display', [
                ['', str.default],
                ['d{bp}-none', str.hidden],
                ['d{bp}-block', 'Block'],
                ['d{bp}-flex', 'Flex'],
                ['d{bp}-inline-block', 'Inline block'],
            ], true),
            classSelect(str.textalign, 'textalign', [
                ['', str.default],
                ['text{bp}-start', str.start],
                ['text{bp}-center', str.center],
                ['text{bp}-end', str.end],
            ], true),
            classSelect(str.textcolour, 'textcolour', colourOptions('text-', [
                ['text-body', 'Body'], ['text-body-secondary', 'Muted'], ['text-white', 'White'],
            ])),
            classSelect(str.background, 'background', colourOptions('bg-', [
                ['bg-body', 'Body'], ['bg-body-tertiary', 'Tertiary'], ['bg-white', 'White'], ['bg-transparent', 'Transparent'],
            ])),
            classSelect(str.fontsize, 'fontsize', [
                ['', str.default], ['fs-1', '1'], ['fs-2', '2'], ['fs-3', '3'], ['fs-4', '4'], ['fs-5', '5'], ['fs-6', '6'],
                ['lead', 'Lead'], ['small', 'Small'],
            ]),
            classSelect(str.fontweight, 'fontweight', [
                ['', str.default], ['fw-light', 'Light'], ['fw-normal', 'Normal'], ['fw-semibold', 'Semibold'], ['fw-bold', 'Bold'],
            ]),
            classSelect(str.border, 'border', [
                ['', str.default], ['border', str.all], ['border-top', str.top], ['border-bottom', str.bottom],
                ['border-start', str.start], ['border-end', str.end], ['border-0', str.none],
            ]),
            classSelect(str.bordercolour, 'bordercolour', colourOptions('border-')),
            classSelect(str.rounded, 'rounded', [
                ['', str.default], ['rounded-0', '0'], ['rounded-1', '1'], ['rounded-2', '2'], ['rounded-3', '3'],
                ['rounded-4', '4'], ['rounded-5', '5'], ['rounded-circle', 'Circle'], ['rounded-pill', 'Pill'],
            ]),
            classSelect(str.shadow, 'shadow', [
                ['', str.default], ['shadow-none', str.none], ['shadow-sm', 'Small'], ['shadow', 'Regular'], ['shadow-lg', 'Large'],
            ]),
            classSelect(str.width, 'width', [
                ['', str.default], ['w-25', '25%'], ['w-50', '50%'], ['w-75', '75%'], ['w-100', '100%'], ['w-auto', 'Auto'],
            ]),
        ],
    });

    // The Moodle blocks.
    var icons = {courses: 'products', categories: 'categories', form: 'form', faq: 'list'};

    /**
     * The parameters of a block placeholder.
     * @param {HTMLElement} node
     * @returns {Object}
     */
    function readParams(node) {
        try {
            return JSON.parse(node.getAttribute('data-local-pg-params') || '{}') || {};
        } catch (e) {
            return {};
        }
    }

    /**
     * Show the block rendered by the server inside its placeholder.
     * @param {HTMLElement} node
     * @returns {Promise}
     */
    function renderBlock(node) {
        var url = cfg.wwwroot + '/lib/ajax/service.php?sesskey=' + encodeURIComponent(cfg.sesskey)
            + '&info=local_pg_render_block';
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify([{
                index: 0,
                methodname: 'local_pg_render_block',
                args: {
                    pageid: cfg.pageid,
                    name: node.getAttribute('data-local-pg-block'),
                    params: JSON.stringify(readParams(node)),
                },
            }]),
        }).then(function(response) {
            return response.json();
        }).then(function(result) {
            if (result[0] && !result[0].error) {
                node.innerHTML = result[0].data.html;
            }
        });
    }
    Vvveb.localPgRenderBlock = renderBlock;

    var group = [];
    (cfg.blocks || []).forEach(function(block) {
        var defaults = {};
        block.params.forEach(function(param) {
            defaults[param.key] = param.default;
        });
        var attributes = {};
        attributes['data-local-pg-block'] = block.name;
        var type = 'local_pg/' + block.name;
        group.push(type);

        Vvveb.Components.extend('_base', type, {
            name: block.title,
            image: 'icons/' + (icons[block.name] || 'components') + '.svg',
            attributes: attributes,
            html: '<div class="local-pg-block" data-local-pg-block="' + block.name + '" data-local-pg-params=\''
                + JSON.stringify(defaults) + '\'></div>',
            afterDrop: function(node) {
                renderBlock(node);
                return node;
            },
            properties: block.params.map(function(param) {
                return {
                    name: param.label,
                    key: 'localpg_block_' + param.key,
                    inline: false,
                    col: 12,
                    sort: -100,
                    inputtype: param.type === 'select' ? SelectInput : NumberInput,
                    data: param.type === 'select' ? {options: param.options} : {min: param.min, max: param.max, step: 1},
                    init: function(node) {
                        var params = readParams(node);
                        return String(params[param.key] !== undefined ? params[param.key] : param.default);
                    },
                    onChange: function(node, value) {
                        var params = readParams(node);
                        var old = node.getAttribute('data-local-pg-params');
                        params[param.key] = param.type === 'number' ? parseInt(value, 10) || param.default : value;
                        node.setAttribute('data-local-pg-params', JSON.stringify(params));
                        Vvveb.Undo.addMutation({
                            type: 'attributes',
                            target: node,
                            attributeName: 'data-local-pg-params',
                            oldValue: old,
                            newValue: node.getAttribute('data-local-pg-params'),
                        });
                        renderBlock(node);
                        return node;
                    },
                };
            }),
        });
    });
    if (group.length) {
        Vvveb.ComponentsGroup.Moodle = group;
    }
})(localPgEditor);
