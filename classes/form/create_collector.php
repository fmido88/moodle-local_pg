<?php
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

namespace local_pg\form;

use core\output\html_writer;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Creating a collector form.
 *
 * @package    local_pg
 * @copyright  2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class create_collector extends \moodleform {
    /**
     * Form definition.
     * @return void
     */
    protected function definition() {
        global $PAGE;
        $mform = $this->_form;

        $mform->addElement('hidden', 'elementsjson', json_encode([]));
        $mform->setType('elementsjson', PARAM_RAW);
        $mform->addElement('html', '<div data-region="collector-elements"></div>');
        $mform->addElement('select', 'newelementtype', get_string('newelementtype', 'local_pg'), [
            'text'        => get_string('form_text_element', 'local_pg'),
            'textarea'    => get_string('form_textarea_element', 'local_pg'),
            'select'      => get_string('form_select_element', 'local_pg'),
            'multiselect' => get_string('form_multiselect_element', 'local_pg'),
            'checkbox'    => get_string('form_checkbox_element', 'local_pg'),
            'static'      => get_string('form_static_element', 'local_pg'),
        ]);
        $mform->addElement('button', 'addelement', get_string('addelement', 'local_pg'));

        $mform->addElement('text', 'name', get_string('form_name', 'local_pg'));
        $mform->settype('name', PARAM_ALPHANUMEXT);
        $mform->addRule('name', get_string('required'), 'required');

        $mform->addElement('text', 'label', get_string('form_label', 'local_pg'));
        $mform->setType('label', PARAM_TEXT);
        $mform->addRule('label', get_string('required'), 'required');

        $mform->addElement('text', 'submit_label', get_string('submit_label', 'local_pg'));
        $mform->setType('submit_label', PARAM_TEXT);

        $mform->addElement('checkbox', 'fullwidth', get_string('fullwidth_labels', 'local_pg'));
        $mform->addElement('checkbox', 'requireslogin', get_string('collector_requireslogin', 'local_pg'));
        $mform->addElement('checkbox', 'anonymous', get_string('collector_anonymous', 'local_pg'));

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('hidden', 'returnurl', $this->optional_param('returnurl', '', PARAM_LOCALURL));
        $mform->setType('returnurl', PARAM_LOCALURL);

        $PAGE->requires->js_call_amd('local_pg/create_collector', 'init', [$mform->getAttribute('id')]);

        $this->add_action_buttons(false, get_string('saveform', 'local_pg'));
    }

    #[\Override()]
    public function validation($data, $files) {
        global $DB;
        $errors = parent::validation($data, $files);

        if (!empty($data['requireslogin']) && !empty($data['anonymous'])) {
            $errors['requireslogin'] = get_string('collector_access_conflict', 'local_pg');
        }

        if (!empty($data['name'])) {
            $select = 'name = :name AND id <> :id';
            $params = ['name' => $data['name'], 'id' => (int)($data['id'] ?? 0)];
            if ($DB->record_exists_select('local_pg_collector_forms', $select, $params)) {
                $errors['name'] = get_string('duplicateformname', 'local_pg');
            }
        }

        $elements = json_decode($data['elementsjson'] ?? '', true);
        $allowed = ['text', 'textarea', 'select', 'multiselect', 'checkbox', 'static'];

        if (!\is_array($elements)) {
            $errors['newelementtype'] = get_string('invalidcollectorelements', 'local_pg');

            return $errors;
        }

        $names = [];
        $elementserrors = [];

        foreach ($elements as $index => $element) {
            if (!\is_array($element)) {
                $elementserrors[] = get_string('invalidcollectorelement', 'local_pg', $index + 1);
                continue;
            }
            $elementtype = $element['element'] ?? '';
            $name = $element['name'] ?? '';
            $label = $element['string'] ?? '';
            $options = $element['options'] ?? '';
            $optionlist = is_string($options) ? array_filter(array_map('trim', explode("\n", $options))) : [];

            if (!\in_array($elementtype, $allowed, true)
                || !\is_string($name) || !collector_builder::is_valid_element_name($name)
                || !\is_string($label)
                || !\is_string($options)
                || (\in_array($elementtype, ['select', 'multiselect'], true) && \count($optionlist) < 2)) {
                $elementserrors[] = get_string('invalidcollectorelement', 'local_pg', $index + 1);
                continue;
            }

            if (\in_array($name, $names, true)) {
                $elementserrors[] = get_string('duplicatecollectorelement', 'local_pg', $name);
                continue;
            }
            $names[] = $name;
        }

        if (!empty($elementserrors)) {
            $elementserrors = array_map(fn ($e) => html_writer::tag('li', $e), $elementserrors);
            $errors['newelementtype'] = html_writer::tag('ul', implode('', $elementserrors));
        }

        return $errors;
    }
}
