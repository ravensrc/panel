@extends('layouts.admin')
@section('title')
    {{ $node->name }}: Allocations
@endsection
@section('content-header')
    <h1>{{ $node->name }}</h1>
@endsection
@section('content')
@include('admin.context')
<details class="variable"><summary>Reserve ports</summary><form action="{{ route('admin.nodes.view.allocation', $node->id) }}" method="POST">
    <section class="chapter">
        <header>
            <h2>Reserve ports</h2>
        </header>
        <div class="fields">
            <div class="field">
                <label for="pAllocationIP" class="control-label">IP Address</label>
                <div>
                    <select class="control" name="allocation_ip" id="pAllocationIP" multiple>
                        @foreach($allocations as $allocation)
                            <option value="{{ $allocation->ip }}">{{ $allocation->ip }}</option>
                        @endforeach
                    </select>
                    <p class="text-muted small">Enter an IP address to assign ports to here.</p>
                </div>
            </div>
            <div class="field">
                <label for="pAllocationIP" class="control-label">IP Alias</label>
                <div>
                    <input type="text" id="pAllocationAlias" class="control" name="allocation_alias" placeholder="alias" />
                    <p class="text-muted small">If you would like to assign a default alias to these allocations enter it here.</p>
                </div>
            </div>
            <div class="field">
                <label for="pAllocationPorts" class="control-label">Ports</label>
                <div>
                    <select class="control" name="allocation_ports[]" id="pAllocationPorts" multiple></select>
                    <p class="text-muted small">Enter individual ports or port ranges here separated by commas or spaces.</p>
                </div>
            </div>
        </div>
        <footer class="actions">
            {!! csrf_field() !!}
            <button type="submit" class="action primary">Submit</button>
        </footer>
    </section>
</form></details>
<section class="collection">
    <header>
        <h2>Address pool</h2>
    </header>
    <div class="scroll">
        <table class="records" style="margin-bottom:0;">
            <tr>
                <th>
                    <input type="checkbox" aria-label="Select visible unassigned ports" class="select-all-files" data-action="selectAll">
                </th>
                <th>IP Address <button data-open data-target="#allocationModal" aria-label="Remove IP block"><i class="ui-icon i-square-minus"></i></button></th>
                <th>IP Alias</th>
                <th>Port</th>
                <th>Assigned To</th>
                <th>
                    <button type="button" id="mass_actions" class="danger disabled" data-action="selective-deletion">Delete selected</button>
                </th>
            </tr>
            @foreach($node->allocations as $allocation)
                <tr>
                    <td class="middle min-size" data-identifier="type">
                        @if(is_null($allocation->server_id))
                        <input type="checkbox" aria-label="Select port {{ $allocation->port }}" class="select-file" data-action="addSelection">
                        @else
                        <input disabled="disabled" type="checkbox" aria-label="Select port {{ $allocation->port }}" class="select-file" data-action="addSelection">
                        @endif
                    </td>
                    <td class="middle" data-identifier="ip">{{ $allocation->ip }}</td>
                    <td class="middle">
                        <input class="control input-sm" type="text" value="{{ $allocation->ip_alias }}" data-action="set-alias" data-id="{{ $allocation->id }}" placeholder="none" />
                        <span class="input-loader"><i class="ui-icon i-refresh-cw is-spinning"></i></span>
                    </td>
                    <td class="middle" data-identifier="port">{{ $allocation->port }}</td>
                    <td class="middle">
                        @if(! is_null($allocation->server))
                            <a href="{{ route('admin.servers.view', $allocation->server_id) }}">{{ $allocation->server->name }}</a>
                        @endif
                    </td>
                    <td class="middle">
                        @if(is_null($allocation->server_id))
                            <button aria-label="Remove allocation" data-action="deallocate" data-id="{{ $allocation->id }}" class="action danger"><i class="ui-icon i-trash2"></i></button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    </div>
    @if($node->allocations->hasPages())
        <footer class="actions">
            {{ $node->allocations->links('admin.pages') }}
        </footer>
    @endif
</section>
<dialog class="drawer" id="allocationModal">
    <header>
        <button type="button" class="close" data-close aria-label="Close"><i class="ui-icon i-x" aria-hidden="true"></i></button>
        <h4 class="modal-title">Delete Allocations for IP Block</h4>
    </header>
    <form action="{{ route('admin.nodes.view.allocation.removeBlock', $node->id) }}" method="POST">
        <div class="fields">
                    <select class="control" name="ip">
                        @foreach($allocations as $allocation)
                            <option value="{{ $allocation->ip }}">{{ $allocation->ip }}</option>
                        @endforeach
                    </select>
        </div>
        <footer class="actions">
            {{{ csrf_field() }}}
            <button type="button" class="action secondary" data-close>Close</button>
            <button type="submit" class="action danger">Delete Allocations</button>
        </footer>
    </form>
</dialog>
@endsection
@section('footer-scripts')
    @parent
    <script>
    $('[data-action="addSelection"]').on('click', function () {
        updateMassActions();
    });

    $('[data-action="selectAll"]').on('click', function () {
        $('input.select-file:visible:enabled').prop('checked', this.checked);

        updateMassActions();
    });

    $('[data-action="selective-deletion"]').on('click', function () { if (this.classList.contains('disabled')) return;
        deleteSelected();
    });

    $('#pAllocationIP').select2({
        tags: true,
        maximumSelectionLength: 1,
        selectOnClose: true,
        tokenSeparators: [',', ' '],
    });

    $('#pAllocationPorts').select2({
        tags: true,
        selectOnClose: true,
        tokenSeparators: [',', ' '],
    });

    $('button[data-action="deallocate"]').click(function (event) {
        event.preventDefault();
        var element = $(this);
        var allocation = $(this).data('id');
        ravenPrompt({
            title: '',
            text: 'Are you sure you want to delete this allocation?',
            type: 'warning',
            showCancelButton: true,
            allowOutsideClick: true,
            closeOnConfirm: false,
            confirmButtonText: 'Delete',
            confirmButtonColor: '#d9534f',
            showLoaderOnConfirm: true
        }, function () {
            $.ajax({
                method: 'DELETE',
                url: '/admin/nodes/view/' + {{ $node->id }} + '/allocation/remove/' + allocation,
                headers: { 'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content') },
            }).done(function (data) {
                element.parent().parent().addClass('warning').delay(100).fadeOut();
                ravenPrompt({ type: 'success', title: 'Port Deleted!' });
            }).fail(function (jqXHR) {
                console.error(jqXHR);
                ravenPrompt({
                    title: 'Whoops!',
                    text: jqXHR.responseJSON.error,
                    type: 'error'
                });
            });
        });
    });

    var typingTimer;
    $('input[data-action="set-alias"]').keyup(function () {
        clearTimeout(typingTimer);
        $(this).parent().removeClass('has-error has-success');
        typingTimer = setTimeout(sendAlias, 250, $(this));
    });

    var fadeTimers = [];
    function sendAlias(element) {
        element.parent().find('.input-loader').show();
        clearTimeout(fadeTimers[element.data('id')]);
        $.ajax({
            method: 'POST',
            url: '/admin/nodes/view/' + {{ $node->id }} + '/allocation/alias',
            headers: { 'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content') },
            data: {
                alias: element.val(),
                allocation_id: element.data('id'),
            }
        }).done(function () {
            element.parent().addClass('has-success');
        }).fail(function (jqXHR) {
            console.error(jqXHR);
            element.parent().addClass('has-error');
        }).always(function () {
            element.parent().find('.input-loader').hide();
            fadeTimers[element.data('id')] = setTimeout(clearHighlight, 2500, element);
        });
    }

    function clearHighlight(element) {
        element.parent().removeClass('has-error has-success');
    }

    function updateMassActions() {
        if ($('input.select-file:visible:checked').length > 0) {
            $('#mass_actions').removeClass('disabled');
        } else {
            $('#mass_actions').addClass('disabled');
        }
    }

    function deleteSelected() {
        var selectedIds = [];
        var selectedItems = [];
        var selectedItemsElements = [];

        $('input.select-file:visible:checked').each(function () {
            var $parent = $($(this).closest('tr'));
            var id = $parent.find('[data-action="deallocate"]').data('id');
            var $ip = $parent.find('td[data-identifier="ip"]');
            var $port = $parent.find('td[data-identifier="port"]');
            var block = `${$ip.text()}:${$port.text()}`;

            selectedIds.push({
                id: id
            });
            selectedItems.push(block);
            selectedItemsElements.push($parent);
        });

        if (selectedItems.length !== 0) {
            var formattedItems = "";
            var i = 0;
            $.each(selectedItems, function (key, value) {
                formattedItems += (value + ", ");
                i++;
                return i < 5;
            });

            formattedItems = formattedItems.slice(0, -2);
            if (selectedItems.length > 5) {
                formattedItems += ', and ' + (selectedItems.length - 5) + ' other(s)';
            }

            ravenPrompt({
                type: 'warning',
                title: '',
                text: 'Are you sure you want to delete the following allocations: ' + formattedItems + '?',
                html: true,
                showCancelButton: true,
                showConfirmButton: true,
                closeOnConfirm: false,
                showLoaderOnConfirm: true
            }, function () {
                $.ajax({
                    method: 'DELETE',
                    url: '/admin/nodes/view/' + {{ $node->id }} + '/allocations',
                    headers: {'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')},
                    data: JSON.stringify({
                        allocations: selectedIds
                    }),
                    contentType: 'application/json',
                    processData: false
                }).done(function () {
                    $('.records input:checked').each(function () {
                        $(this).prop('checked', false);
                    });

                    updateMassActions();
                    $.each(selectedItemsElements, function () {
                        $(this).addClass('warning').delay(200).fadeOut();
                    });

                    ravenPrompt({
                        type: 'success',
                        title: 'Allocations Deleted'
                    });
                }).fail(function (jqXHR) {
                    console.error(jqXHR);
                    ravenPrompt({
                        type: 'error',
                        title: 'Whoops!',
                        html: true,
                        text: 'An error occurred while attempting to delete these allocations. Please try again.',
                    });
                });
            });
        } else {
            ravenPrompt({
                type: 'warning',
                title: '',
                text: 'Please select allocation(s) to delete.',
            });
        }
    }
    </script>
@endsection
