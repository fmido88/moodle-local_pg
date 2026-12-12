<?php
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

namespace local_pg\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Rename a saved template.
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class template_rename extends \moodleform {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'action', 'rename');
        $mform->setType('action', PARAM_ALPHA);

        $mform->addElement('text', 'name', get_string('templatename', 'local_pg'), ['maxlength' => 255, 'size' => 50]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');

        $this->add_action_buttons();
    }

    #[\Override]
    public function validation($data, $files) {
        global $DB;
        $errors = parent::validation($data, $files);
        $name = trim((string)$data['name']);
        if ($name === '') {
            $errors['name'] = get_string('templatenamerequired', 'local_pg');
        } else {
            $type = $DB->get_field('local_pg_templates', 'type', ['id' => $data['id']]);
            $select = 'type = :type AND name = :name AND id <> :id';
            if ($DB->record_exists_select('local_pg_templates', $select, ['type' => $type, 'name' => $name, 'id' => $data['id']])) {
                $errors['name'] = get_string('templateexists', 'local_pg', s($name));
            }
        }
        return $errors;
    }
}
