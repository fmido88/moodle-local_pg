// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Form element editor for the collector builder.
 *
 * @module     local_pg/create_collector
 * @copyright  2026 Mohammad Farouk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import $ from 'jquery';
import Templates from 'core/templates';
import {getStrings} from 'core/str';

// Keep in sync with \local_pg\form\collector_builder::RESERVED_NAMES.
const RESERVED_NAMES = [
    'formid', 'contextid', 'name', 'userid', 'contact', 'sesskey', 'submitbutton', 'cancel',
    'pgwebsite', 'id', 'mform_isexpanded_id_label',
];

const stringsIds = [
    {key: 'element_name', component: 'local_pg'},
    {key: 'element_string', component: 'local_pg'},
    {key: 'element_selectoptions', component: 'local_pg'},
    {key: 'element_type', component: 'local_pg'},
    {key: 'element_default', component: 'local_pg'},
    {key: 'element_defaultchecked', component: 'local_pg'},
    {key: 'element_required', component: 'local_pg'},
    {key: 'element_requiredchecked', component: 'local_pg'},
    {key: 'element_multiple', component: 'local_pg'},
    {key: 'invalid_element_name', component: 'local_pg'},
    {key: 'invalid_element_options', component: 'local_pg'},
    {key: 'missing_element_name', component: 'local_pg'},
    {key: 'removeelement', component: 'local_pg'},
    {key: 'moveelementup', component: 'local_pg'},
    {key: 'moveelementdown', component: 'local_pg'},
];
let strings = getStrings(stringsIds);
const labels = {};

let elements = [];

/**
 * The div container at which added elements will be rendered.
 * @type {JQuery<HTMLElement>}
 */
let container;
/**
 * Json hidden input fort all custom elements.
 * @type {JQuery<HTMLElement>}
 */
let payload;

const prefetchedIcons = {};
const iconKeys = {
    remove: 'i/delete',
    up: 'i/up',
    down: 'i/down',
};

const makeInput = (name, value, type = 'text') => {
    const field = document.createElement('input');
    field.type = type;
    field.name = name;
    field.value = value || '';
    return field;
};

const appendField = (row, labelText, field, index, fieldName) => {
    const group = document.createElement('div');
    group.className = 'form-group row';

    if (field.type === 'checkbox') {
        const wrapper = document.createElement('div');
        wrapper.className = 'col-md-9 offset-md-3';
        const control = document.createElement('div');
        control.className = 'custom-control custom-checkbox';
        field.id = `collector-${index}-${fieldName}`;
        field.className = 'custom-control-input';
        const label = document.createElement('label');
        label.className = 'custom-control-label';
        label.htmlFor = field.id;
        label.textContent = labelText;
        control.append(field, label);
        wrapper.append(control);
        group.append(wrapper);
    } else {
        const label = document.createElement('label');
        label.className = 'col-md-3 col-form-label';
        label.htmlFor = `collector-${index}-${fieldName}`;
        label.textContent = labelText;
        field.id = label.htmlFor;
        field.classList.add('form-control');
        const wrapper = document.createElement('div');
        wrapper.className = 'col-md-9';
        wrapper.append(field);
        group.append(label, wrapper);
    }
    row.append(group);
};

const sync = () => {
    elements.forEach((element, index) => {
        element.sortorder = index + 1;
    });
    payload.val(JSON.stringify(elements));
};

const render = () => {
    container.empty();
    elements.forEach((element, index) => {
        const row = document.createElement('fieldset');
        row.className = 'collector-element-row';
        row.dataset.elementIndex = index;
        const legend = document.createElement('legend');
        legend.className = 'collector-element-legend';
        legend.textContent = `${index + 1}. ${element.element}`;
        row.append(legend);

        const name = makeInput('collector-name', element.name);
        name.dataset.collectorField = 'name';
        name.placeholder = labels.name;
        const string = makeInput('collector-string', element.string);
        string.dataset.collectorField = 'string';
        string.placeholder = labels.string;
        appendField(row, labels.name, name, index, 'name');
        appendField(row, labels.string, string, index, 'string');

        if (element.element === 'text') {
            const dataType = document.createElement('select');
            dataType.name = 'collector-type';
            dataType.dataset.collectorField = 'type';
            [['PARAM_TEXT', 'Text'], ['PARAM_INT', 'Integer'], ['PARAM_FLOAT', 'Decimal'],
                ['PARAM_EMAIL', 'Email'], ['PARAM_URL', 'URL']].forEach(([value, text]) => {
                dataType.add(new Option(text, value, value === element.type, value === element.type));
            });
            appendField(row, labels.type, dataType, index, 'type');
        }

        if (['select', 'multiselect'].includes(element.element)) {
            const options = document.createElement('textarea');
            options.name = 'collector-options';
            options.dataset.collectorField = 'options';
            options.placeholder = labels.selectoptions;
            options.value = element.options || '';
            appendField(row, labels.selectoptions, options, index, 'options');

            const multiple = makeInput('collector-multiple', '', 'checkbox');
            multiple.dataset.collectorField = 'multiple';
            multiple.checked = Boolean(element.multiple || element.element === 'multiselect');
            appendField(row, labels.multiple, multiple, index, 'multiple');
        }

        // We don't add default value for static elements.
        if (element.element !== 'static') {
            const defReq = {
                defaultType: 'text',
                defaultLabel: labels.default,
                requiredLabel: labels.required,
            };
            switch (element.element) {
                case 'checkbox':
                    defReq.defaultType = 'checkbox';
                    defReq.defaultLabel = labels.defaultchecked;
                    defReq.requiredLabel = labels.requiredchecked;
                    break;
                case 'textarea':
                    defReq.defaultType = 'textarea';
                    break;
                default:
                    break;
            }
            const defaultValue = makeInput('collector-default', element.default, defReq.defaultType);
            defaultValue.dataset.collectorField = 'default';
            defaultValue.placeholder = defReq.defaultLabel;
            appendField(row, defReq.defaultLabel, defaultValue, index, 'default');

            const required = makeInput('collector-required', '', 'checkbox');
            required.dataset.collectorField = 'required';
            required.checked = Boolean(element.required);
            appendField(row, defReq.requiredLabel, required, index, 'required');
        }

        [['remove', 0, labels.remove], ['up', -1, labels.up], ['down', 1, labels.down]].forEach(([action, offset, text]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-secondary btn-sm mr-1';
            button.title = text;
            button.setAttribute('aria-label', text);
            button.insertAdjacentHTML('afterbegin', prefetchedIcons[action]);
            if (action === 'up') {
                button.disabled = index === 0;
            } else if (action === 'down') {
                button.disabled = index === elements.length - 1;
            }
            button.addEventListener('click', () => {
                if (action === 'remove') {
                    elements.splice(index, 1);
                } else {
                    [elements[index], elements[index + offset]] = [elements[index + offset], elements[index]];
                }
                sync();
                render();
            });
            row.append(button);
        });
        container.append(row);
    });
    sync();
};

const validate = () => {
    let valid = true;
    container.find('[data-collector-field]').removeClass('is-invalid').removeAttr('aria-invalid');
    container.find('.collector-validation-error').remove();
    elements.forEach((element, index) => {
        const row = container.find(`[data-element-index="${index}"]`);
        const name = row.find('[data-collector-field="name"]');
        const options = row.find('[data-collector-field="options"]');
        let message = '';
        if (!/^[a-z][a-z0-9_-]*$/.test(element.name || '') || RESERVED_NAMES.includes(element.name)) {
            message = element.name ? labels.invalidName : labels.missingName;
            name.addClass('is-invalid').attr('aria-invalid', 'true');
        } else if (['select', 'multiselect'].includes(element.element)
                && (element.options || '').split('\n').map(option => option.trim()).filter(Boolean).length < 2) {
            message = labels.invalidOptions;
            options.addClass('is-invalid').attr('aria-invalid', 'true');
        }
        if (message) {
            valid = false;
            const feedback = document.createElement('div');
            feedback.className = 'invalid-feedback d-block collector-validation-error';
            feedback.textContent = message;
            row.append(feedback);
        }
    });
    return valid;
};

const init = async formid => {
    const form = $('form#' + formid);
    const addButton = form.find('[name="addelement"]');
    const typeSelect = form.find('[name="newelementtype"]');
    container = form.find('[data-region="collector-elements"]');
    payload = form.find('[name="elementsjson"]');

    if (!form.length || !container.length || !payload.length || !addButton.length || !typeSelect.length) {
        return;
    }

    elements = payload.val() ? JSON.parse(payload.val()) : [];
    strings = await strings;

    stringsIds.forEach((value, index) => {
        let key = value.key;
        key = key.replace('element_', '');
        labels[key] = strings[index];
    });

    const iconsToRender = Object.entries(iconKeys).filter(([action]) => !prefetchedIcons[action]);
    await Promise.all(iconsToRender.map(([action, key]) => {
        return Templates.renderPix(key, 'core', labels[action]).then(html => {
            prefetchedIcons[action] = html;
            return html;
        });
    }));

    const types = ['text', 'textarea', 'select', 'multiselect', 'checkbox', 'static'];


    container.on('input change', '[data-collector-field]', function() {
        const field = this.dataset.collectorField;
        const row = this.closest('[data-element-index]');
        const index = Number(row.dataset.elementIndex);
        elements[index][field] = this.type === 'checkbox' ? this.checked : this.value;
        sync();
    });

    form.on('submit', event => {
        if (!validate()) {
            event.preventDefault();
        }
    });

    addButton.on('click', event => {
        event.preventDefault();
        if (!types.includes(typeSelect.val())) {
            return;
        }
        elements.push({
            element: typeSelect.val(), name: '', string: '', options: '', type: 'PARAM_TEXT', "default": '',
            required: false, multiple: typeSelect.val() === 'multiselect',
        });
        render();
    });
    render();
};

export {init};