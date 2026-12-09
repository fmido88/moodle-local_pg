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

/**
 * Plugin strings are defined here.
 *
 * @package     local_pg
 * @category    string
 * @copyright   2025 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
$string['addpage'] = 'Add page';
$string['addquestion'] = 'Add question';
$string['allowguest'] = 'Allow guests';
$string['cachedef_pages'] = 'Cache pages contents.';
$string['confirmpagedelete'] = 'Confirm deletion of page: {$a} , knowing that this operation is irreversible ';
$string['content'] = 'Content';
$string['css'] = 'CSS Code';
$string['csssyntaxerror'] = 'Syntax error in CSS code: {$a}';
$string['deletepage'] = 'Delete page';
$string['deletequestionconfirm'] = 'Are you sure you want to delete this question?';
$string['editpage'] = 'Edit page';
$string['faq'] = 'Frequently asked questions';
$string['invalidcss'] = 'Invalid css code';
$string['invalidjs'] = 'Invalid js code';
$string['js'] = 'Javascript Code';
$string['jssyntaxerror'] = 'Syntax error in JavaScript code: {$a}';
$string['layout'] = 'Page layout';
$string['page_urls'] = 'Page urls';
$string['pagedeleted'] = 'Page deleted';
$string['pageid'] = 'Page ID';
$string['pagenotfound'] = 'Page not found';
$string['pages'] = 'Pages';
$string['parent'] = 'Parent page';
$string['pg:add'] = 'Add page';
$string['pg:delete'] = 'Delete page';
$string['pg:edit'] = 'Edit page';
$string['pg:viewhidden'] = 'View hidden pages';
$string['pluginname'] = 'Pages';
$string['pnav'] = 'Show in primary navigation';
$string['privacy:metadata:local_pg_collector_data'] = 'Responses submitted through collector forms.';
$string['privacy:metadata:local_pg_collector_data:collected_data'] = 'The values the user entered in the form.';
$string['privacy:metadata:local_pg_collector_data:contact'] = 'The phone or email given by a visitor who was not logged in.';
$string['privacy:metadata:local_pg_collector_data:responded'] = 'Whether the response has been answered.';
$string['privacy:metadata:local_pg_collector_data:timecreated'] = 'The time the response was submitted.';
$string['privacy:metadata:local_pg_collector_data:userid'] = 'The id of the user who submitted the response.';
$string['privacy:metadata:local_pg_collector_forms'] = 'Collector forms created by the user.';
$string['privacy:metadata:local_pg_collector_forms:usermodified'] = 'The id of the last user who edited the form.';
$string['privacy:metadata:local_pg_faq'] = 'Frequently asked questions added by the user.';
$string['privacy:metadata:local_pg_faq:usermodified'] = 'The id of the last user who edited the question.';
$string['privacy:metadata:local_pg_pages'] = 'Custom pages added to this site by the user.';
$string['privacy:metadata:local_pg_pages:usermodified'] = 'The id of the last user edited the page.';
$string['privacy:path:responses'] = 'Form responses';
$string['public'] = 'Public';
$string['requireauth'] = 'Requires logins (no guests)';
$string['requirelogin'] = 'Require logins (allow guests)';
$string['shortname'] = 'Short name';
$string['shortnameexists'] = 'A page with this short name already exists';
$string['snav'] = 'Show in secondary navigation';
$string['title'] = 'Title';
$string['unpublished'] = 'Unpublished';
$string['usefullinks'] = 'Useful links';
$string['usermodified'] = 'User modified';
$string['visibility'] = 'Visibility';
$string['form_label'] = 'Form label';
$string['form_name'] = 'Form name';
$string['submit_label'] = 'Submit button label';
$string['fullwidth_labels'] = 'Use full-width labels';
$string['addelement'] = 'Add element';
$string['duplicatecollectorelement'] = 'The element name {$a} is used more than once.';
$string['element_default'] = 'Default value';
$string['element_defaultchecked'] = 'Checked by default';
$string['element_name'] = 'Element name';
$string['element_required'] = 'Required';
$string['element_requiredchecked'] = 'Required to be checked';
$string['element_multiple'] = 'Allow multiple selections';
$string['element_selectoptions'] = 'Options (one per line)';
$string['element_string'] = 'Display label';
$string['element_type'] = 'Data type';
$string['element_options'] = 'Options';
$string['form_checkbox_element'] = 'Checkbox';
$string['form_multiselect_element'] = 'Multi-select';
$string['form_select_element'] = 'Select';
$string['form_static_element'] = 'Static text';
$string['form_text_element'] = 'Text';
$string['form_textarea_element'] = 'Textarea';
$string['collector_anonymous'] = 'Allow anonymous submissions';
$string['collector_requireslogin'] = 'Require users to log in';
$string['collector_access_conflict'] = 'Anonymous submissions cannot be enabled when login is required.';
$string['contact'] = 'Contact information';
$string['contact_help'] = 'Enter an email address or phone number so the form owner can contact you.';
$string['formcreated'] = 'Collector form created.';
$string['collectorform'] = 'Collector form';
$string['collectorform_help'] = 'Select the required collector form to be added to your page, press "Get" and copy the code and paste it into the editor in the desired location. To create a new form click "Create" then afterword return to this edit page and click "Refresh" to be displayed in the forms list';
$string['selectcollector'] = 'Select a collector form';
$string['insertcollector'] = 'Get';
$string['refreshcollectors'] = 'Refresh';
$string['createcollector'] = 'Create a new collector form';
$string['onlyonecollector'] = 'Only one collector form may be added to a page.';
$string['deletecollector'] = 'Delete collector form';
$string['confirmdeletecollector'] = 'Delete collector form {$a}? Its responses will also be deleted and its blocks will be removed from affected pages.';
$string['collectordeleted'] = 'Collector form deleted. {$a} response(s) were deleted.';
$string['collectorblocksremoved'] = 'Collector blocks were removed from these pages: {$a}.';
$string['pg:createform'] = 'Create collector forms';
$string['pg:editform'] = 'Edit collector forms';
$string['pg:deleteform'] = 'Delete collector forms';
$string['pg:viewresponses'] = 'View collector responses in page contexts';
$string['pg:markresponded'] = 'Mark collector responses as responded';
$string['pg:deleteresponses'] = 'Delete collector responses';
$string['collectorforms'] = 'Collector forms';
$string['collectorresponses'] = 'Collector responses';
$string['collectorformentity'] = 'Collector form';
$string['responseentity'] = 'Collector response';
$string['responses'] = 'Responses';
$string['formid'] = 'Form ID';
$string['userid'] = 'User ID';
$string['responded'] = 'Responded';
$string['timecreated'] = 'Submitted';
$string['markresponded'] = 'Mark as responded';
$string['editform'] = 'Edit collector form';
$string['deleteform'] = 'Delete collector form';
$string['responsemarked'] = 'Response marked as responded.';
$string['responsedeleted'] = 'Response deleted.';
$string['id'] = 'ID';
$string['contextid'] = 'Context ID';
$string['collected_data'] = 'Collected data';
$string['name'] = 'Name';
$string['label'] = 'Label';
$string['requireslogin'] = 'Requires login';
$string['anonymous'] = 'Anonymous';
$string['timemodified'] = 'Modified';
$string['page'] = 'Page';
$string['markselectedresponded'] = 'Mark selected as responded';
$string['deleteselectedresponses'] = 'Delete selected responses';
$string['collectorloginrequired'] = 'Log in to fill in this form.';
$string['collectorsubmitted'] = 'Thank you, your answers were sent.';
$string['contactinvalid'] = 'Enter a valid email address or phone number.';
$string['deleteresponseconfirm'] = 'Delete this response? This cannot be undone.';
$string['deleteresponsesconfirm'] = 'Delete {$a} selected response(s)? This cannot be undone.';
$string['duplicateformname'] = 'Another collector form already uses this name.';
$string['honeypot'] = 'Leave this field empty';
$string['invalidcollectorelement'] = 'Element {$a} is incomplete or has an unsupported type.';
$string['invalidcollectorelements'] = 'The form elements definition is invalid.';
$string['invalid_element_name'] = 'Start with a lowercase letter, then use lowercase letters, digits, hyphens or underscores. Some names are used by the form itself: formid, contextid, name, userid, contact, sesskey, submitbutton, cancel, id.';
$string['invalid_element_options'] = 'Enter at least two options, one per line.';
$string['missing_element_name'] = 'Element name is required.';
$string['moveelementdown'] = 'Move down';
$string['moveelementup'] = 'Move up';
$string['newelementtype'] = 'New element type';
$string['removeelement'] = 'Remove';
$string['saveform'] = 'Save form';
