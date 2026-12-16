@extends('layouts.admin')
@section('title')
    Server — {{ $server->name }}: Databases
@endsection
@section('content-header')
    <h1>{{ $server->name }}</h1>
@endsection
@section('content')
@include('admin.context')
<div class="notice info">
    Database passwords can be viewed when <a href="/server/{{ $server->uuidShort }}/databases">visiting this server</a> on the front-end.
</div>
<section class="collection">
    <header>
        <h2>Database access</h2>
    </header>
    <div class="scroll"><table class="records">
            <tr>
                <th>Database</th>
                <th>Username</th>
                <th>Connections From</th>
                <th>Host</th>
                <th>Max Connections</th>
                <th></th>
            </tr>
            @foreach($server->databases as $database)
                <tr>
                    <td>{{ $database->database }}</td>
                    <td>{{ $database->username }}</td>
                    <td>{{ $database->remote }}</td>
                    <td><code>{{ $database->host->host }}:{{ $database->host->port }}</code></td>
                    @if($database->max_connections != null)
                        <td>{{ $database->max_connections }}</td>
                    @else
                        <td>Unlimited</td>
                    @endif
                    <td class="text-center">
                        <button aria-label="Reset database password" data-action="reset-password" data-id="{{ $database->id }}" class="action primary"><i class="ui-icon i-refresh-cw"></i></button>
                        <button aria-label="Delete database" data-action="remove" data-id="{{ $database->id }}" class="action danger"><i class="ui-icon i-trash2"></i></button>
                    </td>
                </tr>
            @endforeach
        </table>
    </div>
</section>
<details class="variable"><summary>New database</summary><section class="chapter">
    <header>
        <h2>Provision database</h2>
    </header>
    <form action="{{ route('admin.servers.view.database', $server->id) }}" method="POST">
        <div class="fields">
            <div class="field">
                <label for="pDatabaseHostId" class="control-label">Database Host</label>
                <select id="pDatabaseHostId" name="database_host_id" class="control">
                    @foreach($hosts as $host)
                        <option value="{{ $host->id }}">{{ $host->name }}</option>
                    @endforeach
                </select>
                <p class="text-muted small">Select the host database server that this database should be created on.</p>
            </div>
            <div class="field">
                <label for="pDatabaseName" class="control-label">Database</label>
                <div class="input-group">
                    <span class="input-group-addon">s{{ $server->id }}_</span>
                    <input id="pDatabaseName" type="text" name="database" class="control" placeholder="database" />
                </div>
            </div>
            <div class="field">
                <label for="pRemote" class="control-label">Connections</label>
                <input id="pRemote" type="text" name="remote" class="control" value="%" />
                <p class="text-muted small">This should reflect the IP address that connections are allowed from. Uses standard MySQL notation. If unsure leave as <code>%</code>.</p>
            </div>
            <div class="field">
                <label for="pmax_connections" class="control-label">Concurrent Connections</label>
                <input id="pmax_connections" type="text" name="max_connections" class="control"/>
                <p class="text-muted small">This should reflect the max number of concurrent connections from this user to the database. Leave empty for unlimited.</p>
            </div>
        </div>
        <footer class="actions">
            {!! csrf_field() !!}
            <p class="text-muted small">A username and password for this database will be randomly generated after form submission.</p>
            <input type="submit" class="action primary" value="Create Database" />
        </footer>
    </form>
</section></details>
@endsection
@section('footer-scripts')
    @parent
    <script>
    $('#pDatabaseHost').select2();
    $('[data-action="remove"]').click(function (event) {
        event.preventDefault();
        var self = $(this);
        ravenPrompt({
            title: '',
            type: 'warning',
            text: 'Are you sure that you want to delete this database? There is no going back, all data will immediately be removed.',
            showCancelButton: true,
            confirmButtonText: 'Delete',
            confirmButtonColor: '#d9534f',
            closeOnConfirm: false,
            showLoaderOnConfirm: true,
        }, function () {
            $.ajax({
                method: 'DELETE',
                url: '/admin/servers/view/{{ $server->id }}/database/' + self.data('id') + '/delete',
                headers: { 'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content') },
            }).done(function () {
                self.parent().parent().slideUp();
                ravenPrompt.close();
            }).fail(function (jqXHR) {
                console.error(jqXHR);
                ravenPrompt({
                    type: 'error',
                    title: 'Whoops!',
                    text: (typeof jqXHR.responseJSON.error !== 'undefined') ? jqXHR.responseJSON.error : 'An error occurred while processing this request.'
                });
            });
        });
    });
    $('[data-action="reset-password"]').click(function (e) {
        e.preventDefault();
        var block = $(this);
        $(this).addClass('disabled').find('i').addClass('is-spinning');
        $.ajax({
            type: 'PATCH',
            url: '/admin/servers/view/{{ $server->id }}/database',
            headers: { 'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content') },
            data: { database: $(this).data('id') },
        }).done(function (data) {
            ravenPrompt({
                type: 'success',
                title: '',
                text: 'The password for this database has been reset.',
            });
        }).fail(function(jqXHR, textStatus, errorThrown) {
            console.error(jqXHR);
            var error = 'An error occurred while trying to process this request.';
            if (typeof jqXHR.responseJSON !== 'undefined' && typeof jqXHR.responseJSON.error !== 'undefined') {
                error = jqXHR.responseJSON.error;
            }
            ravenPrompt({
                type: 'error',
                title: 'Whoops!',
                text: error
            });
        }).always(function () {
            block.removeClass('disabled').find('i').removeClass('is-spinning');
        });
    });
    </script>
@endsection
