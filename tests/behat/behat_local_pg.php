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
        if (!\local_pg\external\analyse_draft::is_available()) {
            // The analyser belongs to theme_seo: without it the editor has no live score to show.
            return;
        }
        $this->spin(function () {
            if (!$this->evaluate_script('return /^\d+$/.test(document.body.dataset.localPgSeoScore || "")')) {
                throw new \Exception('The visual editor shows no SEO score yet.');
            }
            return true;
        }, [], behat_base::get_extended_timeout());
    }

    /**
     * The SEO panel of the visual editor shows the results of a group of checks (seo, aeo or geo) with their score.
     *
     * @Then /^the SEO panel of the visual editor should show (?P<group_string>seo|aeo|geo) results with a score$/
     * @param string $group
     */
    public function seo_panel_shows_group(string $group): void {
        if (!\local_pg\external\analyse_draft::is_available()) {
            // The analyser belongs to theme_seo: without it the panel has no results.
            return;
        }
        $this->spin(function () use ($group) {
            $found = $this->evaluate_script(
                "return document.querySelectorAll('#local-pg-seo-results [data-group=\"$group\"] [data-region=\"group-score\"]')"
                . ".length > 0 && document.querySelectorAll('#local-pg-seo-results [data-check]').length > 0;"
            );
            if (!$found) {
                throw new \Exception("The SEO panel has no $group results with a score yet.");
            }
            return true;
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
     * Open a url of the plugin like a search engine (the MoodleBot user agent, no cookie) and check the text.
     * Only for scenarios without javascript, the browser of the others sets its own user agent.
     *
     * @Then /^opening "(?P<path_string>[^"]*)" of local_pg as a search engine shows "(?P<text_string>[^"]*)"$/
     * @param string $path
     * @param string $text
     */
    public function opening_as_search_engine_shows(string $path, string $text): void {
        $session = $this->getSession();
        $session->restart();
        $session->setRequestHeader('User-Agent', 'MoodleBot/1.0 (Behat)');
        $session->visit($this->locate_path('/local/pg/' . ltrim($path, '/')));
        $content = $session->getPage()->getText();
        // Leave the page (Behat fails a step that ends on an error page) and the crawler user agent.
        $session->visit($this->locate_path('/'));
        $session->restart();
        if (strpos($content, $text) === false) {
            throw new \Exception("Text '$text' not found for the search engine, found: " . substr($content, 0, 300));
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

    /**
     * Run a script of the editor and return its result as a string.
     *
     * @param string $body javascript statements ending with a return
     * @return string
     */
    protected function editor_script(string $body): string {
        return (string) $this->evaluate_script("return (function() { $body })();");
    }

    /**
     * The html of the editable content of the canvas.
     *
     * @Then /^the content of the visual editor should (?P<not_string>not )?contain "(?P<text_string>[^"]*)"$/
     * @param string $not "not " when the text must be missing
     * @param string $text
     */
    public function editor_content_contains(?string $not, string $text): void {
        $needle = json_encode($text);
        $found = $this->editor_script("return Vvveb.Builder.frameBody.innerHTML.indexOf($needle) !== -1 ? 'yes' : 'no';");
        $mustbemissing = !empty($not);
        if (($found === 'yes') === $mustbemissing) {
            throw new \Exception("The content of the visual editor " . ($mustbemissing ? 'contains' : 'does not contain') . " '$text'.");
        }
    }

    /**
     * Drag a component from the components list to the end of the first paragraph, like a user does.
     *
     * @When /^I drag the "(?P<type_string>[^"]*)" component into the visual editor canvas$/
     * @param string $type component type, like html/heading
     */
    public function i_drag_component(string $type): void {
        $type = json_encode($type);
        $result = $this->editor_script(<<<JS
            var item = document.querySelector('.components-list li[data-type=' + JSON.stringify($type) + ']');
            var target = Vvveb.Builder.frameBody.querySelector('p');
            if (!item || !target) {
                return 'missing item or target';
            }
            var rect = target.getBoundingClientRect();
            var x = rect.left + rect.width / 2;
            var y = rect.top + rect.height * 0.8;
            var fire = function(el, name) {
                el.dispatchEvent(new MouseEvent(name, {bubbles: true, cancelable: true, clientX: x, clientY: y,
                    view: window.FrameWindow}));
            };
            item.dispatchEvent(new MouseEvent('mousedown', {bubbles: true, cancelable: true, which: 1, button: 0}));
            var over = window.FrameDocument.elementFromPoint(x, y) || target;
            fire(over, 'mousemove');
            fire(over, 'mousemove');
            fire(over, 'mouseup');
            return Vvveb.Builder.isDragging ? 'still dragging' : 'ok';
        JS);
        if ($result !== 'ok') {
            throw new \Exception('Dragging the component failed: ' . $result);
        }
    }

    /**
     * Start moving the first paragraph with its drag handle, and drop it at the end of the content (or elsewhere).
     *
     * @When /^I move the first paragraph of the visual editor (?P<where_string>to the end|inside itself|outside the canvas)$/
     * @param string $where
     */
    public function i_move_first_paragraph(string $where): void {
        $where = json_encode($where);
        $result = $this->editor_script(<<<JS
            var root = Vvveb.Builder.frameBody;
            var first = root.querySelector('p');
            var last = Array.from(root.children).filter(function(el) {
                return el.tagName !== 'NEWSECTION';
            }).pop();
            Vvveb.Builder.selectNode(first);
            document.getElementById('drag-btn').dispatchEvent(
                new MouseEvent('mousedown', {bubbles: true, cancelable: true, which: 1, button: 0}));
            var rect = ($where === 'inside itself' ? first : last).getBoundingClientRect();
            var x = rect.left + rect.width / 2;
            var y = rect.top + rect.height * 0.9;
            var fire = function(el, name) {
                el.dispatchEvent(new MouseEvent(name, {bubbles: true, cancelable: true, clientX: x, clientY: y,
                    view: window.FrameWindow}));
            };
            var over = window.FrameDocument.elementFromPoint(x, y) || last;
            fire(over, 'mousemove');
            fire(over, 'mousemove');
            if ($where === 'outside the canvas') {
                document.body.dispatchEvent(new MouseEvent('mouseup', {bubbles: true}));
            } else {
                fire(over, 'mouseup');
            }
            return Vvveb.Builder.isDragging ? 'still dragging' : 'ok';
        JS);
        if ($result !== 'ok') {
            throw new \Exception('Moving the paragraph failed: ' . $result);
        }
    }

    /**
     * Nothing used while dragging is left in the content.
     *
     * @Then /^the visual editor content should have no drag leftovers$/
     */
    public function no_drag_leftovers(): void {
        $left = $this->editor_script(<<<JS
            var root = Vvveb.Builder.frameBody;
            var green = root.querySelectorAll('[style*="limegreen"]').length;
            var dragged = root.querySelectorAll('.is-dragged').length;
            var clean = Vvveb.localPgGetContent();
            return green + ' placeholders, ' + dragged + ' dragged, saved html has '
                + (clean.indexOf('limegreen') !== -1 || clean.indexOf('is-dragged') !== -1 ? 'leftovers' : 'none');
        JS);
        if ($left !== '0 placeholders, 0 dragged, saved html has none') {
            throw new \Exception('Drag leftovers in the content: ' . $left);
        }
    }

    /**
     * The order of the paragraphs of the content, by their text.
     *
     * @Then /^the paragraphs of the visual editor should be "(?P<texts_string>[^"]*)"$/
     * @param string $texts texts separated by |
     */
    public function paragraphs_should_be(string $texts): void {
        $actual = $this->editor_script(
            "return Array.from(Vvveb.Builder.frameBody.querySelectorAll('p')).map(function(p) { return p.textContent.trim(); })"
            . ".join('|');"
        );
        if ($actual !== $texts) {
            throw new \Exception("The paragraphs are '$actual', expected '$texts'.");
        }
    }

    /**
     * Undo or redo with the buttons of the editor.
     *
     * @When /^I (?P<action_string>undo|redo) in the visual editor$/
     * @param string $action
     */
    public function i_undo_redo(string $action): void {
        $this->execute_script("document.getElementById('$action-btn').click();");
    }

    /**
     * Every image of the panels (component and template thumbnails) must load.
     *
     * @Then /^the thumbnails of the visual editor should load$/
     */
    public function thumbnails_should_load(): void {
        $result = $this->editor_script(<<<JS
            var urls = [];
            document.querySelectorAll('.components-list li[data-type]').forEach(function(li) {
                var match = /url\\("?([^")]+)"?\\)/.exec(li.style.backgroundImage || '');
                if (match) {
                    urls.push(match[1]);
                }
            });
            document.querySelectorAll('#left-panel img').forEach(function(img) {
                if (img.getAttribute('src') && img.getAttribute('src').indexOf('data:') !== 0) {
                    urls.push(img.src);
                }
            });
            var broken = [];
            urls.forEach(function(url) {
                var request = new XMLHttpRequest();
                request.open('GET', url, false);
                try {
                    request.send();
                    if (request.status !== 200) {
                        broken.push(request.status + ' ' + url);
                    }
                } catch (e) {
                    broken.push('error ' + url);
                }
            });
            return urls.length < 10 ? 'only ' + urls.length + ' thumbnails' : broken.join(', ');
        JS);
        if ($result !== '') {
            throw new \Exception('Thumbnails that do not load: ' . $result);
        }
    }

    /**
     * The pages list of the editor.
     *
     * @Then /^the pages list of the visual editor should show "(?P<title_string>[^"]*)"$/
     * @param string $title
     */
    public function pages_list_should_show(string $title): void {
        $needle = json_encode($title);
        $found = $this->editor_script(
            "return Array.from(document.querySelectorAll('#filemanager li.file')).some(function(li) {"
            . " return li.textContent.indexOf($needle) !== -1; }) ? 'yes' : 'no';"
        );
        if ($found !== 'yes') {
            throw new \Exception("The pages list does not show '$title'.");
        }
    }

    /**
     * Click a button of the editor by its selector.
     *
     * @When /^I click "(?P<selector_string>[^"]*)" in the visual editor$/
     * @param string $selector
     */
    public function i_click_in_editor(string $selector): void {
        $selector = json_encode($selector);
        $this->execute_script("document.querySelector($selector).click();");
    }

    /**
     * Choose a layout of the page in the editor and wait for the canvas to reload.
     *
     * @When /^I select the layout "(?P<layout_string>[^"]*)" in the visual editor$/
     * @param string $layout
     */
    public function i_select_layout(string $layout): void {
        $layout = json_encode($layout);
        $this->execute_script(
            "var select = document.getElementById('local-pg-layout'); select.value = $layout;"
            . " select.dispatchEvent(new Event('change'));"
        );
        $this->the_canvas_uses_layout(trim($layout, '"'));
    }

    /**
     * The canvas is rendered in a layout.
     *
     * @Then /^the canvas of the visual editor should use the "(?P<layout_string>[^"]*)" layout$/
     * @param string $layout
     */
    public function the_canvas_uses_layout(string $layout): void {
        $this->spin(function () use ($layout) {
            $class = $this->editor_script(
                "var doc = window.FrameDocument; return doc && doc.body && doc.body.classList.contains('local-pg-canvas')"
                . " && Vvveb.Builder.frameBody && doc.body.classList.contains('pagelayout-$layout') ? 'yes' : 'no';"
            );
            if ($class !== 'yes') {
                throw new \Exception("The canvas does not use the layout $layout yet.");
            }
            return true;
        }, [], behat_base::get_extended_timeout());
        $this->wait_for_canvas_idle();
    }

    /**
     * Set the advanced css and javascript of the page in the dialog of the editor.
     *
     * @When /^I set the advanced "(?P<field_string>css|js)" of the visual editor to "(?P<value_string>[^"]*)"$/
     * @param string $field
     * @param string $value
     */
    public function i_set_advanced(string $field, string $value): void {
        $field = json_encode($field);
        $value = json_encode($value);
        $this->execute_script(<<<JS
            (function() {
                document.getElementById('local-pg-advanced-btn').click();
                var modal = document.getElementById('local-pg-advanced');
                modal.querySelector('#local-pg-advanced-' + $field).value = $value;
                modal.querySelector('#local-pg-advanced-apply').click();
            })();
        JS);
    }

    /**
     * The advanced dialog is hidden until it is asked for.
     *
     * @Then /^the advanced editing of the visual editor should be hidden$/
     */
    public function advanced_hidden(): void {
        $shown = $this->editor_script(
            "var modal = document.getElementById('local-pg-advanced'); return modal && modal.classList.contains('show') ? 'yes' : 'no';"
        );
        if ($shown === 'yes') {
            throw new \Exception('The advanced editing is shown by default.');
        }
    }

    /**
     * Open the preview of the editor and wait for the draft to be shown.
     *
     * @When /^I open the preview of the visual editor$/
     */
    public function i_open_preview(): void {
        $this->execute_script("Vvveb.Gui.preview();");
        $this->spin(function () {
            $ready = $this->editor_script(
                "var f = document.querySelector('iframe.local-pg-editor-preview-frame');"
                . "try { return f && f.contentDocument && f.contentDocument.querySelector('.local-pg') ? 'yes' : 'no'; }"
                . "catch (e) { return 'no'; }"
            );
            if ($ready !== 'yes') {
                throw new \Exception('The preview is not loaded yet.');
            }
            return true;
        }, [], behat_base::get_extended_timeout());
    }

    /**
     * What the preview shows: its text, layout and the box of the page.
     *
     * @Then /^the preview of the visual editor should show "(?P<text_string>[^"]*)" in the "(?P<layout_string>[^"]*)" layout$/
     * @param string $text
     * @param string $layout
     */
    public function preview_should_show(string $text, string $layout): void {
        $needle = json_encode($text);
        $result = $this->editor_script(
            "var d = document.querySelector('iframe.local-pg-editor-preview-frame').contentDocument;"
            . " var box = d.querySelector('.local-pg');"
            . " return (box.innerText.indexOf($needle) !== -1 ? 'text' : 'no text') + ' '"
            . " + (d.body.classList.contains('pagelayout-$layout') ? 'layout' : 'wrong layout') + ' '"
            . " + (box.classList.contains('generalbox') ? 'box' : 'no box');"
        );
        if ($result !== 'text layout box') {
            throw new \Exception('The preview does not match the page: ' . $result);
        }
    }

    /**
     * The real page (not the editor) uses a layout.
     *
     * @Then /^the page should use the "(?P<layout_string>[^"]*)" layout$/
     * @param string $layout
     */
    public function page_uses_layout(string $layout): void {
        $class = $this->evaluate_script("return document.body.classList.contains('pagelayout-$layout') ? 'yes' : 'no';");
        if ($class !== 'yes') {
            throw new \Exception("The page does not use the layout $layout.");
        }
    }

    /**
     * The css of the page is applied to its paragraphs.
     *
     * @Then /^the paragraphs of the page should be coloured "(?P<colour_string>[^"]*)"$/
     * @param string $colour like rgb(255, 0, 0)
     */
    public function paragraphs_coloured(string $colour): void {
        $needle = json_encode($colour);
        $this->spin(function () use ($needle) {
            $actual = $this->evaluate_script(
                "return (function() { var p = document.querySelector('#region-main p');"
                . " return p ? getComputedStyle(p).color : 'no paragraph'; })();"
            );
            if (json_encode($actual) !== $needle) {
                throw new \Exception("The colour of the paragraph is $actual");
            }
            return true;
        }, [], behat_base::get_extended_timeout());
    }

    /**
     * The advanced fields of the editor hold the saved css and js.
     *
     * @Then /^the advanced "(?P<field_string>css|js)" of the visual editor should be "(?P<value_string>[^"]*)"$/
     * @param string $field
     * @param string $value
     */
    public function advanced_should_be(string $field, string $value): void {
        $field = json_encode($field);
        $this->execute_script("document.getElementById('local-pg-advanced-btn').click();");
        $actual = $this->editor_script(
            "return document.getElementById('local-pg-advanced-' + $field).value;"
        );
        $this->execute_script("bootstrap.Modal.getInstance(document.getElementById('local-pg-advanced')).hide();");
        if ($actual !== $value) {
            throw new \Exception("The advanced field is '$actual', expected '$value'.");
        }
    }

    /**
     * The layout shown in the editor list.
     *
     * @Then /^the layout of the visual editor should be "(?P<layout_string>[^"]*)"$/
     * @param string $layout
     */
    public function editor_layout_should_be(string $layout): void {
        $actual = $this->editor_script("return document.getElementById('local-pg-layout').value;");
        if ($actual !== $layout) {
            throw new \Exception("The layout is '$actual', expected '$layout'.");
        }
    }

    /**
     * Wait until the editor shows a page (after leaving to another page of its list).
     *
     * @Then /^the visual editor should show the local_pg page "(?P<shortname_string>[^"]*)"$/
     * @param string $shortname
     */
    public function editor_shows_page(string $shortname): void {
        global $DB;
        $id = (int) $DB->get_field('local_pg_pages', 'id', ['shortname' => $shortname], MUST_EXIST);
        $this->spin(function () use ($id) {
            $state = $this->evaluate_script(
                "return window.localPgEditor && localPgEditor.pageid === $id && document.body.dataset.localPgReady === '1'"
                . " ? 'yes' : 'no';"
            );
            if ($state !== 'yes') {
                throw new \Exception('The visual editor does not show the page yet.');
            }
            return true;
        }, [], behat_base::get_extended_timeout());
        $this->wait_for_canvas_idle();
    }
}
