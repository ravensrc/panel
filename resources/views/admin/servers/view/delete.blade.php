@extends('layouts.admin')
@section('title')
    Server — {{ $server->name }}: Delete
@endsection
@section('content-header')
    <h1>{{ $server->name }}</h1>
@endsection
@section('content')
@include('admin.context')
<section class="chapter">
    <header>
        <h2>Remove server</h2>
    </header>
    <div class="fields">
        <p>This action will attempt to delete the server from both the panel and daemon. If either one reports an error the action will be cancelled.</p>
        <p class="text-danger small">Deleting a server is an irreversible action. <strong>All server data</strong> (including files and users) will be removed from the system.</p>
    </div>
    <footer class="actions">
        <form id="deleteform" action="{{ route('admin.servers.view.delete', $server->id) }}" method="POST">
            {!! csrf_field() !!}
            <button id="deletebtn" class="action danger">Safely Delete This Server</button>
        </form>
    </footer>
</section>
<section class="chapter caution">
    <header>
        <h2>Force removal</h2>
    </header>
    <div class="fields">
        <p>This action will attempt to delete the server from both the panel and daemon. If the daemon does not respond, or reports an error the deletion will continue.</p>
        <p class="text-danger small">Deleting a server is an irreversible action. <strong>All server data</strong> (including files and users) will be removed from the system. This method may leave dangling files on your daemon if it reports an error.</p>
    </div>
    <footer class="actions">
        <form id="forcedeleteform" action="{{ route('admin.servers.view.delete', $server->id) }}" method="POST">
            {!! csrf_field() !!}
            <input type="hidden" name="force_delete" value="1" />
            <button id="forcedeletebtn" class="action danger">Forcibly Delete This Server</button>
        </form>
    </footer>
</section>
@endsection
@section('footer-scripts')
    @parent
    <script>
    $('#deletebtn').click(function (event) {
        event.preventDefault();
        ravenPrompt({
            title: '',
            type: 'warning',
            text: 'Are you sure that you want to delete this server? There is no going back, all data will immediately be removed.',
            showCancelButton: true,
            confirmButtonText: 'Delete',
            confirmButtonColor: '#d9534f',
            closeOnConfirm: false
        }, function () {
            $('#deleteform').submit()
        });
    });

    $('#forcedeletebtn').click(function (event) {
        event.preventDefault();
        ravenPrompt({
            title: '',
            type: 'warning',
            text: 'Are you sure that you want to delete this server? There is no going back, all data will immediately be removed.',
            showCancelButton: true,
            confirmButtonText: 'Delete',
            confirmButtonColor: '#d9534f',
            closeOnConfirm: false
        }, function () {
            $('#forcedeleteform').submit()
        });
    });
    </script>
@endsection
