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
 * Insert or replace the collector form block in the page editor.
 *
 * @module     local_pg/collector_editor
 * @copyright  2026 Mohammad Farouk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import $ from 'jquery';
import Ajax from 'core/ajax';
import Template from 'core/templates';

const getFormsList = async(pageid = 0) => {
    let requests = Ajax.call([{
        methodname: "local_pg_get_forms_list",
        args: {
            pageid: pageid
        }
    }]);
    return await requests[0];
};

const init = config => {
    const form = $(`#${config.formid}`);
    const select = form.find('[name="collectorformid"]');
    const insert = form.find('[name="insertcollector"]');
    const refresh = form.find('[name="refreshcollectors"]');
    if (!form.length || !select.length || !insert.length || !refresh.length) {
        return;
    }

    const refreshText = refresh.text();

    insert.on('click', event => {
        event.preventDefault();
        const id = Number(select.val());
        if (!id) {
            return;
        }
        const block = `{{#collectorform}}${id}{{/collectorform}}`;
        form.find('input[name="collectorcode"]').val(block);
    });

    refresh.on('click', async event => {
        event.preventDefault();
        refresh.attr('disabled', true);
        refresh.html(await Template.render('core/loading'));

        let options = await getFormsList(config.pageid || 0);

        select.find('option').not('[value=""]').remove();
        options.forEach((obj) => {
            let option = document.createElement('option');
            option.value = obj.id;
            option.innerText = obj.name + ' - ' + obj.label;
            select.append(option);
        });
        refresh.html(refreshText);
        refresh.removeAttr('disabled');
    });
};

export {init};