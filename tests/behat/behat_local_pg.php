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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Behat steps of local_pg.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_pg extends behat_base {
    /**
     * Open a page made with local_pg by its short name.
     *
     * @Given /^I open the local_pg page "(?P<shortname_string>[^"]*)"$/
     * @param string $shortname
     */
    public function i_open_the_local_pg_page(string $shortname): void {
        $this->execute('behat_general::i_visit', ['/local/pg/index.php?shortname=' . urlencode($shortname)]);
    }

    /**
     * Open the visual editor of a page and wait for its canvas.
     *
     * @Given /^I open the visual editor of the local_pg page "(?P<shortname_string>[^"]*)"$/
     * @param string $shortname
     */
    public function i_open_the_visual_editor(string $shortname): void {
        $this->i_open_the_visual_editor_in($shortname, '');
    }

    /**
     * Open the visual editor of the variant of a page in a language.
     *
     * @Given /^I open the visual editor of the local_pg page "(?P<shortname_string>[^"]*)" in "(?P<lang_string>[a-z_]+)"$/
     * @param string $shortname
     * @param string $lang
     */
    public function i_open_the_visual_editor_in(string $shortname, string $lang): void {
        global $DB;
        $id = $DB->get_field('local_pg_pages', 'id', ['shortname' => $shortname], MUST_EXIST);
        $this->execute('behat_general::i_visit', ['/local/pg/design.php?id=' . $id . ($lang ? '&lang=' . $lang : '')]);
        $this->spin(function () {
            return $this->evaluate_script('return document.body.dataset.localPgReady === "1"');
        }, [], behat_base::get_extended_timeout());
        $this->wait_for_canvas_idle();
    }

    /**
     * Wait for the javascript of the canvas frame.
     *
     * The canvas is a Moodle page of its own (strings, templates), Behat only waits for the pending
     * javascript of the top window, a request still running when the scenario ends breaks the next one.
     */
    protected function wait_for_canvas_idle(): void {
        $this->spin(function () {
            $state = $this->evaluate_script('
                var frame = document.querySelector("#iframe-wrapper iframe");
                var win = frame && frame.contentWindow;
                if (!win || !win.document) {
                    return "no canvas";
                }
                if (win.document.readyState !== "complete") {
                    return "canvas " + win.document.readyState;
                }
                var pending = win.M && win.M.util && win.M.util.pending_js || [];
                return pending.length ? "pending " + pending.join(", ") : "";
            ');
            if (!empty($state)) {
                throw new \Exception('The canvas of the visual editor is busy: ' . $state);
            }
            return true;
        }, [], behat_base::get_extended_timeout());
    }

    /**
     * Check what the editor can select in its canvas: elements of the page content only.
     *
     * @Then /^only the content of the page can be selected in the visual editor$/
     */
    public function only_content_selectable(): void {
        $script = <<<JS
            return (function() {
                var doc = window.FrameDocument;
                var click = function(el) {
                    el.dispatchEvent(new MouseEvent('click', {bubbles: true, cancelable: true}));
                    return Vvveb.Builder.selectedEl;
                };
                var inside = click(doc.querySelector('#local-pg-editable > *'));
                var outside = click(doc.querySelector('nav, header, footer'));
                return !!inside && inside.closest('#local-pg-editable') !== null && outside === inside;
            })();
        JS;
        if (!$this->evaluate_script($script)) {
            throw new \Exception('Elements outside the page content can be selected, or the content cannot.');
        }
    }

    /**
     * Add a Bootstrap 5 component after the first element of the content and set one of its properties.
     *
     * @When /^I add the "(?P<type_string>[^"]*)" component with "(?P<key_string>[^"]*)" set to "(?P<value_string>[^"]*)" in the visual editor$/
     * @param string $type component type, like html/alert
     * @param string $key property key in the settings panel
     * @param string $value
     */
    public function i_add_component(string $type, string $key, string $value): void {
        $type = json_encode($type);
        $key = json_encode($key);
        $value = json_encode($value);
        $this->execute_script(<<<JS
            (function() {
                var first = window.FrameDocument.querySelector('#local-pg-editable > *');
                var el = generateElements(Vvveb.Components.get($type).html)[0];
                first.after(el);
                Vvveb.Builder.selectNode(el);
                Vvveb.Builder.loadNodeComponent(el);
                var input = document.querySelector('[data-key=' + $key + '] select, [data-key=' + $key + '] input');
                input.value = $value;
                input.dispatchEvent(new Event('change', {bubbles: true}));
            })();
        JS);
    }

    /**
     * Set a property of the selected element in the settings panel.
     *
     * @When /^I set the "(?P<key_string>[^"]*)" property to "(?P<value_string>[^"]*)" in the visual editor$/
     * @param string $key property key, like localpg_p
     * @param string $value
     */
    public function i_set_property(string $key, string $value): void {
        $key = json_encode($key);
        $value = json_encode($value);
        $this->execute_script(<<<JS
            (function() {
                var input = document.querySelector('[data-key=' + $key + '] select, [data-key=' + $key + '] input');
                input.value = $value;
                input.dispatchEvent(new Event('change', {bubbles: true}));
            })();
        JS);
    }

    /**
     * Wait for the Moodle blocks of the canvas to be rendered.
     *
     * @Then /^the "(?P<text_string>[^"]*)" block should show "(?P<expected_string>[^"]*)" in the visual editor$/
     * @param string $name block name, like courses
     * @param string $text
     */
    public function block_should_show(string $name, string $text): void {
        $name = json_encode($name);
        $text = json_encode($text);
        $this->spin(function () use ($name, $text) {
            return $this->evaluate_script("return Array.from(window.FrameDocument.querySelectorAll("
                . "'[data-local-pg-block=' + $name + ']')).some(function(el) { return el.textContent.indexOf($text) !== -1; });");
        }, [], behat_base::get_extended_timeout());
    }

    /**
     * Set a field of the SEO panel of the visual editor.
     *
     * @When /^I set the SEO "(?P<field_string>title|description|keywords|image)" to "(?P<value_string>[^"]*)" in the visual editor$/
     * @param string $field
     * @param string $value
     */
    public function i_set_seo_field(string $field, string $value): void {
        $field = json_encode($field);
        $value = json_encode($value);
        $this->execute_script(<<<JS
            (function() {
                var input = document.querySelector('#local-pg-seo [data-meta=' + $field + ']');
                input.value = $value;
                input.dispatchEvent(new Event('input', {bubbles: true}));
            })();
        JS);
    }

    /**
     * Check a field of the SEO panel of the visual editor.
     *
     * @Then /^the SEO "(?P<field_string>title|description|keywords|image)" should be "(?P<value_string>[^"]*)" in the visual editor$/
     * @param string $field
     * @param string $value
     */
    public function seo_field_should_be(string $field, string $value): void {
        $selector = json_encode('#local-pg-seo [data-meta=' . $field . ']');
        $actual = $this->evaluate_script("return document.querySelector($selector).value;");
        if ($actual !== $value) {
            throw new \Exception("The SEO $field is '$actual', expected '$value'.");
        }
    }

    /**
     * Wait for the live SEO score of the visual editor.
     *
     * @Then /^the visual editor should show an SEO score$/
     */
    public function editor_shows_seo_score(): void {
        $this->spin(function () {
            return $this->evaluate_script('return /^\d+$/.test(document.body.dataset.localPgSeoScore || "")');
        }, [], behat_base::get_extended_timeout());
    }

    /**
     * Change the text of the first paragraph of the content.
     *
     * @When /^I set the first paragraph to "(?P<text_string>[^"]*)" in the visual editor$/
     * @param string $text
     */
    public function i_set_first_paragraph(string $text): void {
        $text = json_encode($text);
        $this->execute_script("window.FrameDocument.querySelector('#local-pg-editable p').textContent = $text;");
    }

    /**
     * Save in the visual editor and wait for the answer.
     *
     * @When /^I save the visual editor$/
     */
    public function i_save_the_visual_editor(): void {
        $this->execute_script("var b = document.querySelector('#top-panel .save-btn'); b.removeAttribute('disabled'); b.click();");
        $this->spin(function () {
            return $this->evaluate_script('return document.body.dataset.localPgSaved === "1"');
        }, [], behat_base::get_extended_timeout());
    }

    /**
     * Save an element of the canvas as a template with the "Save as reusable" button of the editor.
     *
     * @When /^I save "(?P<selector_string>[^"]*)" of the visual editor as a "(?P<type_string>section|block|page)" template named "(?P<name_string>[^"]*)"$/
     * @param string $selector css selector inside the page content, ignored for a page
     * @param string $type
     * @param string $name
     */
    public function i_save_as_template(string $selector, string $type, string $name): void {
        $selector = json_encode($selector);
        $type = json_encode($type);
        $name = json_encode($name);
        $this->execute_script(<<<JS
            (function() {
                delete document.body.dataset.localPgTemplateSaved;
                if ($type === 'page') {
                    document.querySelector('#top-panel .local-pg-save-template').click();
                } else {
                    var node = window.FrameDocument.querySelector('#local-pg-editable ' + $selector);
                    Vvveb.Builder.selectNode(node);
                    document.getElementById('save-reusable-btn').click();
                }
            })();
        JS);
        $this->spin(function () {
            return $this->evaluate_script('return (function() { var d = document.getElementById("local-pg-template-dialog");'
                . 'return !!d && d.classList.contains("show"); })();');
        }, [], behat_base::get_extended_timeout());
        $this->execute_script(<<<JS
            (function() {
                var dialog = document.getElementById('local-pg-template-dialog');
                dialog.querySelector('[name=name]').value = $name;
                dialog.querySelector('[name=type]').value = $type;
                dialog.querySelector('[type=submit]').click();
            })();
        JS);
        $this->spin(function () {
            return $this->evaluate_script('return !!document.body.dataset.localPgTemplateSaved');
        }, [], behat_base::get_extended_timeout());
    }

    /**
     * Insert a template listed in the sections or blocks panel after the first element of the content.
     *
     * @When /^I insert the "(?P<name_string>[^"]*)" template in the visual editor$/
     * @param string $name
     */
    public function i_insert_template(string $name): void {
        $name = json_encode($name);
        $found = $this->evaluate_script(<<<JS
            return (function() {
                var all = Object.values(Vvveb.Sections._sections).concat(Object.values(Vvveb.Blocks._blocks));
                var template = all.find(function(t) { return t.name === $name && String(t.type).indexOf('local_pg_template/') === 0; });
                if (!template) {
                    return false;
                }
                var listed = document.querySelector('.sections-list [data-type="' + template.type + '"], '
                    + '.blocks-list [data-type="' + template.type + '"]');
                if (!listed) {
                    return false;
                }
                var first = window.FrameDocument.querySelector('#local-pg-editable > *');
                var el = generateElements(template.html)[0];
                first.after(el);
                template.afterDrop(el);
                return true;
            })();
        JS);
        if (!$found) {
            throw new \Exception("The template '" . json_decode($name) . "' is not listed in the visual editor.");
        }
    }

    /**
     * Open a url of the plugin that is expected to be refused, check the message and leave the page.
     * (Behat fails any step that ends on an error page, so the check and the exit happen in one step.)
     *
     * @Then /^trying to open "(?P<path_string>[^"]*)" of local_pg shows "(?P<text_string>[^"]*)"$/
     * @param string $path the path under /local/pg/, like create_form.php or index.php?shortname=draft
     * @param string $text
     */
    public function trying_to_open_shows(string $path, string $text): void {
        $this->getSession()->visit($this->locate_path('/local/pg/' . ltrim($path, '/')));
        $content = $this->getSession()->getPage()->getText();
        $this->getSession()->visit($this->locate_path('/'));
        if (strpos($content, $text) === false) {
            throw new \Exception("Text '$text' not found on the page, found: " . substr($content, 0, 300));
        }
    }

    /**
     * The text of the page inside the preview window (the iframe of the preview modal).
     *
     * @Then /^the page preview should show "(?P<text_string>[^"]*)"$/
     * @param string $text
     */
    public function the_page_preview_should_show(string $text): void {
        $needle = json_encode($text);
        $this->spin(function () use ($needle) {
            return $this->evaluate_script(
                'return (function(){var f=document.querySelector("iframe.local-pg-preview-frame");' .
                'try{return !!f && !!f.contentDocument && f.contentDocument.body.innerText.indexOf(' . $needle . ')>=0;}' .
                'catch(e){return false;}})();'
            );
        }, [], behat_base::get_extended_timeout());
    }

    /**
     * The preview window is large enough to see a page.
     *
     * @Then /^the page preview should be large$/
     */
    public function the_page_preview_should_be_large(): void {
        $size = $this->evaluate_script(
            'return (function(){var f=document.querySelector("iframe.local-pg-preview-frame");' .
            'return f.clientWidth + "x" + f.clientHeight + "/" + window.innerWidth + "x" + window.innerHeight;})();'
        );
        [$frame, $window] = explode('/', (string) $size);
        [$fw, $fh] = array_map('intval', explode('x', $frame));
        [$ww, $wh] = array_map('intval', explode('x', $window));
        if ($fw < $ww * 0.8 || $fh < $wh * 0.7) {
            throw new \Exception("The preview frame is too small: $frame in a window of $window");
        }
    }
}
