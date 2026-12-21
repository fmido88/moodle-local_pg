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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Building custom form by the user interface.
 *
 * @package    local_pg
 * @copyright  2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class collector_builder extends \moodleform {
    /**
     * Element names used by the form itself, a collector element cannot take them.
     * @var string[]
     */
    public const RESERVED_NAMES = [
        'formid', 'contextid', 'name', 'userid', 'contact', 'sesskey', 'submitbutton', 'cancel',
        self::HONEYPOT, 'id', 'mform_isexpanded_id_label',
    ];

    /**
     * Name of the hidden field that people never fill, bots usually do.
     * @var string
     */
    public const HONEYPOT = 'pgwebsite';

    /** Longest answer of a text field, in characters. */
    public const MAX_TEXT = 1000;

    /** Longest answer of a text area, in characters. */
    public const MAX_TEXTAREA = 10000;

    /** Largest size of all the answers of one submission, in bytes. */
    public const MAX_SUBMISSION = 40000;

    /** Submissions of one visitor to one form in the window below. */
    public const MAX_PER_SESSION = 5;

    /** The window of the limit of one visitor, in seconds. */
    public const SESSION_WINDOW = 600;

    /** Submissions of all the visitors to one form in a minute. */
    public const MAX_PER_MINUTE = 30;

    /**
     * Pattern of a valid element name.
     * @var string
     */
    public const NAME_PATTERN = '/^[a-z][a-z0-9_-]*$/';

    /**
     * The collector form record.
     * @var \stdClass
     */
    protected \stdClass $collector;

    /**
     * The configured collector elements.
     * @var array
     */
    protected array $collectorelements = [];

    /**
     * Context containing the collector form.
     * @var int
     */
    protected int $contextid;

    /**
     * Each collector form gets its own identifier, so a page with several forms
     * only processes the one that was submitted.
     *
     * @return string
     */
    protected function get_form_identifier() {
        return parent::get_form_identifier() . '_' . (int)($this->_customdata['id'] ?? 0);
    }

    /**
     * Whether the current visitor counts as a logged in user for the collector.
     *
     * @return bool
     */
    public static function is_logged_in(): bool {
        return isloggedin() && !isguestuser();
    }

    /**
     * Whether a name can be used for a collector element.
     *
     * @param  string $name
     * @return bool
     */
    public static function is_valid_element_name(string $name): bool {
        return (bool)preg_match(self::NAME_PATTERN, $name) && !\in_array($name, self::RESERVED_NAMES, true);
    }

    /**
     * Whether a contact value looks like an email address or a phone number.
     *
     * @param  string $contact
     * @return bool
     */
    public static function is_valid_contact(string $contact): bool {
        $contact = trim($contact);

        if (validate_email($contact)) {
            return true;
        }

        // A phone number: digits with the usual separators, 6 to 15 digits (E.164 allows 15).
        if (!preg_match('/^\+?[0-9 ().-]+$/', $contact)) {
            return false;
        }
        $digits = \strlen(preg_replace('/\D/', '', $contact));

        return $digits >= 6 && $digits <= 15;
    }

    /**
     * Collector builder definition.
     * @return void
     */
    protected function definition() {
        global $DB, $PAGE;
        $mform = $this->_form;
        $formid = (int)($this->_customdata['id'] ?? 0);
        $contextid = (int)($this->_customdata['contextid'] ?? $PAGE->context->id);

        $formdata = $DB->get_record('local_pg_collector_forms', ['id' => $formid], '*', MUST_EXIST);
        $elements = json_decode($formdata->elementsjson, true);

        if (!\is_array($elements)) {
            throw new \coding_exception('Invalid collector elements JSON.');
        }
        usort($elements, static fn (array $first, array $second): int => ((int)($first['sortorder'] ?? 0)) <=> ((int)($second['sortorder'] ?? 0)));
        $this->collector = $formdata;
        $this->collectorelements = $elements;
        $this->contextid = $contextid;

        if (!empty($formdata->label)) {
            $mform->addElement('header', 'label', format_string($formdata->label));
        }
        $mform->addElement('hidden', 'formid', $formid);
        $mform->setType('formid', PARAM_INT);
        $mform->addElement('hidden', 'contextid', $contextid);
        $mform->setType('contextid', PARAM_INT);
        $mform->addElement('hidden', 'name', $formdata->name);
        $mform->setType('name', PARAM_TEXT);

        // Forms that require login are only built for logged in users, see the collectorform helper.
        // The user is never taken from the submitted data, so nobody can answer in the name of someone else.
        if (!$formdata->anonymous && !self::is_logged_in()) {
            $mform->addElement('text', 'contact', get_string('contact', 'local_pg'));
            $mform->setType('contact', PARAM_TEXT);
            $mform->addRule('contact', get_string('required'), 'required', null, 'client');
            $mform->addHelpButton('contact', 'contact', 'local_pg');
        }

        foreach ($elements as $element) {
            $this->add_collector_element($element);
        }

        // Spam trap: hidden from people (and from screen readers), bots fill every field.
        $mform->addElement('html', \html_writer::start_div('local-pg-hp', ['aria-hidden' => 'true', 'inert' => 'inert']));
        $mform->addElement('text', self::HONEYPOT, get_string('honeypot', 'local_pg'),
            ['autocomplete' => 'off', 'tabindex' => '-1']);
        $mform->setType(self::HONEYPOT, PARAM_RAW);
        $mform->addElement('html', \html_writer::end_div());

        $submitlabel = $formdata->submit_label ?: null;
        $this->add_action_buttons(false, $submitlabel);
    }

    /**
     * Add one configured collector element to the Moodle form.
     *
     * @param  array $element
     * @return void
     */
    protected function add_collector_element(array $element): void {
        $mform = $this->_form;
        $type = $element['element'] ?? '';
        $name = $element['name'] ?? '';
        $label = format_string($element['string'] ?? $name);

        // Forms saved before the names were checked may hold names the form uses itself.
        if (!self::is_valid_element_name($name)) {
            debugging("Collector element name '{$name}' is not allowed, the element is skipped.", DEBUG_DEVELOPER);
            return;
        }

        switch ($type) {
            case 'static':
                $mform->addElement('static', $name, $label, format_text($element['default'] ?? '', FORMAT_PLAIN));

                return;

            case 'select':
            case 'multiselect':
                $options = [];

                foreach (preg_split('/\R/', (string)($element['options'] ?? '')) as $option) {
                    $option = trim($option);

                    if ($option !== '') {
                        $options[$option] = format_string($option);
                    }
                }

                $selectelement = $mform->addElement('select', $name, $label, $options);

                if ($type === 'multiselect' || !empty($element['multiple'])) {
                    $selectelement->setMultiple(true);
                }
                break;

            case 'textarea':
                $mform->addElement('textarea', $name, $label, ['rows' => 5, 'cols' => 60]);
                $mform->setType($name, PARAM_TEXT);
                break;

            case 'checkbox':
                $mform->addElement('checkbox', $name, $label);
                break;

            case 'text':
                $mform->addElement('text', $name, $label);
                $paramtype = $element['type'] ?? 'PARAM_TEXT';

                if (\is_string($paramtype) && \defined($paramtype)) {
                    $paramtype = constant($paramtype);
                }
                $allowedtypes = [PARAM_TEXT, PARAM_INT, PARAM_FLOAT, PARAM_EMAIL, PARAM_URL];
                $mform->setType($name, \in_array($paramtype, $allowedtypes, true) ? $paramtype : PARAM_TEXT);
                break;
            default:
                return;
        }

        if (\array_key_exists('default', $element) && $element['default'] !== '') {
            $default = $element['default'];

            if (($type === 'multiselect' || !empty($element['multiple'])) && \is_string($default)) {
                $default = array_filter(array_map('trim', preg_split('/\R/', $default)));
            }
            $mform->setDefault($name, $default);
        }

        if (!empty($element['required'])) {
            $mform->addRule($name, get_string('required'), 'required', null, 'client');
        }
    }

    /**
     * Validate configured required collector fields on the server.
     *
     * @param  array $data
     * @param  array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        if (isset($data['contact']) && !self::is_valid_contact((string)$data['contact'])) {
            $errors['contact'] = get_string('contactinvalid', 'local_pg');
        }

        foreach ($this->collectorelements as $element) {
            if (empty($element['required']) || ($element['element'] ?? '') === 'static') {
                continue;
            }
            $name = $element['name'] ?? '';
            $value = $data[$name] ?? null;

            if ($value === null || $value === '' || $value === [] || $value === false) {
                $errors[$name] = get_string('required');
            }
        }

        foreach ($this->collectorelements as $element) {
            $name = $element['name'] ?? '';
            $max = match ($element['element'] ?? '') {
                'text'     => self::MAX_TEXT,
                'textarea' => self::MAX_TEXTAREA,
                default    => 0,
            };
            if ($max && isset($data[$name]) && \is_string($data[$name]) && \core_text::strlen($data[$name]) > $max) {
                $errors[$name] = get_string('fieldtoolong', 'local_pg', $max);
            }
        }

        return $errors;
    }

    /**
     * Validate, clean, and save the submitted collector data.
     *
     * Call this after constructing and displaying the form. A return value of
     * false means that the form was not submitted or failed validation.
     *
     * @return int|false The inserted data record id (0 when a spam submission was dropped),
     *                   or false when nothing was submitted or validation failed.
     */
    public function save_submission(): int|false {
        global $DB, $USER;

        $data = $this->get_data();

        if (!$data) {
            return false;
        }

        // A bot filled the trap: act as if the answer was saved, keep nothing.
        if (trim((string)($data->{self::HONEYPOT} ?? '')) !== '') {
            return 0;
        }

        $collected = [];

        foreach ($this->collectorelements as $element) {
            $name = $element['name'] ?? '';

            if (($element['element'] ?? '') === 'static' || !self::is_valid_element_name($name)) {
                continue;
            }
            $collected[$name] = $data->{$name} ?? null;
        }

        $json = json_encode($collected, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (\strlen($json) > self::MAX_SUBMISSION || $this->is_flooded()) {
            \core\notification::error(get_string('toomanysubmissions', 'local_pg'));
            return false;
        }

        $record = (object)[
            'userid'         => (!$this->collector->anonymous && self::is_logged_in()) ? (int)$USER->id : 0,
            'contact'        => isset($data->contact) ? trim($data->contact) : null,
            'formid'         => (int)$this->collector->id,
            'contextid'      => $this->contextid,
            'collected_data' => $json,
            'responded'      => 0,
            'timecreated'    => \core\di::get(\core\clock::class)->time(),
        ];

        $id = $DB->insert_record('local_pg_collector_data', $record);

        $context = \context::instance_by_id($this->contextid, IGNORE_MISSING) ?: \context_system::instance();
        \local_pg\event\response_submitted::create([
            'objectid' => $id,
            'context'  => $context,
            'other'    => ['formid' => (int)$this->collector->id],
        ])->trigger();

        return $id;
    }

    /**
     * Whether too many answers came to the form: from this visitor lately, or from everyone in the last minute.
     *
     * The form of a page is open to anyone, so a bot can send answers until the database is full.
     *
     * @return bool
     */
    protected function is_flooded(): bool {
        global $DB, $SESSION;

        $now = \core\di::get(\core\clock::class)->time();
        $formid = (int)$this->collector->id;

        $times = $SESSION->local_pg_submissions[$formid] ?? [];
        $times = array_values(array_filter($times, static fn($time) => $time > $now - self::SESSION_WINDOW));
        if (\count($times) >= self::MAX_PER_SESSION) {
            $SESSION->local_pg_submissions[$formid] = $times;
            return true;
        }

        $recent = $DB->count_records_select(
            'local_pg_collector_data',
            'formid = :formid AND contextid = :contextid AND timecreated > :since',
            ['formid' => $formid, 'contextid' => $this->contextid, 'since' => $now - MINSECS]
        );
        if ($recent >= self::MAX_PER_MINUTE) {
            return true;
        }

        $times[] = $now;
        $SESSION->local_pg_submissions[$formid] = $times;
        return false;
    }
}
