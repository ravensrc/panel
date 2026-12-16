// Copyright (c) 2015 - 2017 Dane Everitt <dane@daneeveritt.com>
//
// Permission is hereby granted, free of charge, to any person obtaining a copy
// of this software and associated documentation files (the "Software"), to deal
// in the Software without restriction, including without limitation the rights
// to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
// copies of the Software, and to permit persons to whom the Software is
// furnished to do so, subject to the following conditions:
//
// The above copyright notice and this permission notice shall be included in all
// copies or substantial portions of the Software.
//
// THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
// IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
// FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
// AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
// LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
// OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
// SOFTWARE.
$(document).ready(function () {
    const eggs = $('input[name="egg_id"]');
    eggs.filter(':checked').trigger('change');
    const search = document.getElementById('find-egg');
    search.addEventListener('input', () => {
        const query = search.value.trim().toLowerCase();
        let matches = 0;
        eggs.each(function () {
            const card = this.closest('.egg-card');
            const match = this.closest('label').textContent.toLowerCase().includes(query);
            if (match) matches++;
            card.hidden = !match && !this.checked;
        });
        document.getElementById('no-eggs').hidden = matches !== 0;
    });
    search.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') event.preventDefault();
    });

    for (const toggle of document.querySelectorAll('[data-limit]')) {
        const field = document.getElementById(toggle.dataset.limit);
        let prior = toggle.checked ? '' : field.value;
        const update = () => {
            if (toggle.checked && field.value !== toggle.value) prior = field.value;
            field.disabled = toggle.checked;
            field.value = toggle.checked ? '' : prior;
            field.placeholder = toggle.checked ? 'Unlimited' : '';
            toggle.name = toggle.checked ? field.name : '';
        };
        toggle.addEventListener('change', update);
        field.addEventListener('change', () => {
            if (field.value.trim() !== '' && Number(field.value) === Number(toggle.value)) {
                toggle.checked = true;
                update();
            }
        });
        update();
    }

    $('#pPackId').select2({
        placeholder: 'Select a Service Pack',
    });

    $('#pNodeId')
        .select2({
            placeholder: 'Select a Node',
        })
        .change();

    $('#pAllocation').select2({
        placeholder: 'Select a Default Allocation',
    });

    $('#pAllocationAdditional').select2({
        placeholder: 'Select Additional Allocations',
    });
});

$('#pNodeId').on('change', function () {
    currentNode = $(this).val();
    $.each(ravensrc.nodeData, function (i, v) {
        if (v.id == currentNode) {
            $('#pAllocation').html('').select2({
                data: v.allocations,
                placeholder: 'Select a Default Allocation',
            });

            updateAdditionalAllocations();
        }
    });
});

const savedImages = new Map();
let selectedEgg;
$('input[name="egg_id"]').on('change', function () {
    if (!this.checked) return;
    if (selectedEgg) {
        savedImages.set(selectedEgg, {
            image: $('#pDefaultContainer').val(),
            custom: $('#pDefaultContainerCustom').val(),
            skip: $('#egg-options input[type=checkbox]').prop('checked'),
        });
    }
    const card = this.closest('.egg-card');
    const options = document.getElementById('egg-options');
    const animate = selectedEgg && card.animate && !matchMedia('(prefers-reduced-motion: reduce)').matches;
    const cards = animate ? Array.from(card.parentElement.querySelectorAll('.egg-card')) : [];
    const before = cards.map(item => item.getBoundingClientRect());
    card.append(options);
    document.getElementById('find-egg').dispatchEvent(new Event('input'));
    let objectChain = _.get(ravensrc.eggs, $(this).val(), null);

    const images = _.get(objectChain, 'docker_images', {});
    $('#pDefaultContainer').html('');
    const keys = Object.keys(images);
    for (let i = 0; i < keys.length; i++) {
        let opt = document.createElement('option');
        opt.value = images[keys[i]];
        opt.innerText = keys[i] + ' (' + images[keys[i]] + ')';
        $('#pDefaultContainer').append(opt);
    }

    if (!_.get(objectChain, 'startup', false)) {
        $('#pStartup').val('');
    } else {
        $('#pStartup').val(_.get(objectChain, 'startup'));
    }

    $('#pPackId')
        .html('')
        .select2({
            data: [{ id: 0, text: 'No Service Pack' }].concat(
                $.map(_.get(objectChain, 'packs', []), function (item, i) {
                    return {
                        id: item.id,
                        text: item.name + ' (' + item.version + ')',
                    };
                })
            ),
        });

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    const variableIds = {};
    $('#appendVariablesTo').html('');
    $.each(_.get(objectChain, 'variables', []), function (i, item) {
        variableIds[item.env_variable] = 'var_ref_' + item.id;

        let isRequired = item.required === 1 ? '<span class="label label-danger">Required</span> ' : '';
        let dataAppend =
            ' \
            <div class="field"> \
                <label for="var_ref_' +
            escapeHtml(item.id) +
            '" class="control-label">' +
            isRequired +
            escapeHtml(item.name) +
            '</label> \
                <input type="text" id="var_ref_' +
            escapeHtml(item.id) +
            '" autocomplete="off" name="environment[' +
            escapeHtml(item.env_variable) +
            ']" class="control" value="' +
            escapeHtml(item.default_value) +
            '" /> \
                <p class="text-muted small">' +
            escapeHtml(item.description) +
            '<br /> \
                <strong>Access in Startup:</strong> <code>{{' +
            escapeHtml(item.env_variable) +
            '}}</code><br /> \
                <strong>Validation Rules:</strong> <code>' +
            escapeHtml(item.rules) +
            '</code></small></p> \
            </div> \
        ';
        $('#appendVariablesTo').append(dataAppend);
    });

    // If you receive a warning on this line, it should be fine to ignore. this function is
    // defined in "resources/views/admin/servers/new.blade.php" near the bottom of the file.
    if (!selectedEgg) serviceVariablesUpdated(this.value, variableIds);
    else {
        const previous = savedImages.get(this.value);
        if (previous?.image) $('#pDefaultContainer').val(previous.image);
        $('#pDefaultContainerCustom').val(previous?.custom ?? '');
        $('#egg-options input[type=checkbox]').prop('checked', previous?.skip ?? false);
    }
    selectedEgg = this.value;
    if (!animate) return;

    const timing = { duration: 300, easing: 'cubic-bezier(.2,.75,.2,1)' };
    const after = cards.map(item => item.getBoundingClientRect());
    cards.forEach((item, i) => {
        const start = before[i], end = after[i];
        if (!start.width || !end.width) return;
        const dx = start.left - end.left, dy = start.top - end.top;
        const reveal = Math.max(0, end.height - start.height);
        if (!dx && !dy && !reveal) return;
        item.animate([
            { transform: 'translate(' + dx + 'px,' + dy + 'px)', clipPath: 'inset(0 0 ' + reveal + 'px round 12px)' },
            { transform: 'translate(0,0)', clipPath: 'inset(0 0 0px round 12px)' },
        ], timing);
    });
    options.animate([{ opacity: 0, transform: 'translateY(-8px)' }, { opacity: 1, transform: 'none' }],
        { ...timing, delay: 55, fill: 'backwards' });
});

$('#pAllocation').on('change', function () {
    updateAdditionalAllocations();
});

function updateAdditionalAllocations() {
    let currentAllocation = $('#pAllocation').val();
    let currentNode = $('#pNodeId').val();

    $.each(ravensrc.nodeData, function (i, v) {
        if (v.id == currentNode) {
            let allocations = [];

            for (let i = 0; i < v.allocations.length; i++) {
                const allocation = v.allocations[i];

                if (allocation.id != currentAllocation) {
                    allocations.push(allocation);
                }
            }

            $('#pAllocationAdditional').html('').select2({
                data: allocations,
                placeholder: 'Select Additional Allocations',
            });
        }
    });
}

function initUserIdSelect(data) {
    function escapeHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    $('#pUserId').select2({
        ajax: {
            url: '/admin/users/accounts.json',
            dataType: 'json',
            delay: 250,

            data: function (params) {
                return {
                    filter: { email: params.term },
                    page: params.page,
                };
            },

            processResults: function (data, params) {
                return { results: data };
            },

            cache: true,
        },

        data: data,
        escapeMarkup: function (markup) {
            return markup;
        },
        minimumInputLength: 2,
        templateResult: function (data) {
            if (data.loading) return escapeHtml(data.text);

            return (
                '<div class="user-block"> \
                <img class="img-circle img-bordered-xs" src="/profile/avatar/' +
                encodeURIComponent(data.uuid) +
                '" alt="User Image"> \
                <span class="username"> \
                    <a href="#">' +
                escapeHtml(data.name_first) +
                ' ' +
                escapeHtml(data.name_last) +
                '</a> \
                </span> \
                <span class="description"><strong>' +
                escapeHtml(data.email) +
                '</strong> - ' +
                escapeHtml(data.username) +
                '</span> \
            </div>'
            );
        },
        templateSelection: function (data) {
            return (
                '<div> \
                <span> \
                    <img class="img-rounded img-bordered-xs" src="/profile/avatar/' +
                encodeURIComponent(data.uuid) +
                '" style="height:28px;margin-top:-4px;" alt="User Image"> \
                </span> \
                <span style="padding-left:5px;"> \
                    ' +
                escapeHtml(data.name_first) +
                ' ' +
                escapeHtml(data.name_last) +
                ' (<strong>' +
                escapeHtml(data.email) +
                '</strong>) \
                </span> \
            </div>'
            );
        },
    });
}
