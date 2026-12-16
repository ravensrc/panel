@extends('layouts.admin')
@section('title')
    Database Hosts &rarr; View &rarr; {{ $host->name }}
@endsection
@section('content-header')
    <h1>{{ $host->name }}</h1>
@endsection
@section('content')
<form action="{{ route('admin.databases.view', $host->id) }}" method="POST">
    <section class="chapter">
        <header>
            <h2>Database endpoint</h2>
        </header>
        <div class="fields">
            <div class="field">
                <label for="pName" class="form-label">Name</label>
                <input type="text" id="pName" name="name" class="control" value="{{ old('name', $host->name) }}" />
            </div>
            <div class="field">
                <label for="pHost" class="form-label">Host</label>
                <input type="text" id="pHost" name="host" class="control" value="{{ old('host', $host->host) }}" />
                <p class="text-muted small">The IP address or FQDN that should be used when attempting to connect to this MySQL host <em>from the panel</em> to add new databases.</p>
            </div>
            <div class="field">
                <label for="pPort" class="form-label">Port</label>
                <input type="text" id="pPort" name="port" class="control" value="{{ old('port', $host->port) }}" />
                <p class="text-muted small">The port that MySQL is running on for this host.</p>
            </div>
            <div class="field">
                <label for="pNodeId" class="form-label">Linked Node</label>
                <select name="node_id" id="pNodeId" class="control">
                    <option value="">None</option>
                    @foreach($locations as $location)
                        <optgroup label="{{ $location->short }}">
                            @foreach($location->nodes as $node)
                                <option value="{{ $node->id }}" {{ $host->node_id !== $node->id ?: 'selected' }}>{{ $node->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <p class="text-muted small">This setting does nothing other than default to this database host when adding a database to a server on the selected node.</p>
            </div>
        </div>
    </section>
    <section class="chapter">
        <header>
            <h2>Database authentication</h2>
        </header>
        <div class="fields">
            <div class="field">
                <label for="pUsername" class="form-label">Username</label>
                <input type="text" name="username" id="pUsername" class="control" value="{{ old('username', $host->username) }}" />
                <p class="text-muted small">The username of an account that has enough permissions to create new users and databases on the system.</p>
            </div>
            <div class="field">
                <label for="pPassword" class="form-label">Password</label>
                <input type="password" name="password" id="pPassword" class="control" />
                <p class="text-muted small">The password to the account defined. Leave blank to continue using the assigned password.</p>
            </div>
            <hr />
            <p class="text-danger small text-left">The account defined for this database host <strong>must</strong> have the <code>WITH GRANT OPTION</code> permission. If the defined account does not have this permission requests to create databases <em>will</em> fail. <strong>Do not use the same account details for MySQL that you have defined for this panel.</strong></p>
        </div>
        <footer class="actions">
            {!! csrf_field() !!}
            <button name="_method" value="PATCH" class="action primary">Save</button>
            <button name="_method" value="DELETE" class="action danger muted muted-hover" aria-label="Delete"><i class="ui-icon i-trash2"></i></button>
        </footer>
    </section>
</form>
<section class="collection"><header><h2>Databases</h2></header><div class="scroll">
        <table class="records">
            <tr>
                <th>Server</th>
                <th>Database Name</th>
                <th>Username</th>
                <th>Connections From</th>
                <th>Max Connections</th>
                <th></th>
            </tr>
            @foreach($databases as $database)
                <tr>
                    <td class="middle"><a href="{{ route('admin.servers.view', $database->getRelation('server')->id) }}">{{ $database->getRelation('server')->name }}</a></td>
                    <td class="middle">{{ $database->database }}</td>
                    <td class="middle">{{ $database->username }}</td>
                    <td class="middle">{{ $database->remote }}</td>
                    @if($database->max_connections != null)
                        <td class="middle">{{ $database->max_connections }}</td>
                    @else
                        <td class="middle">Unlimited</td>
                    @endif
                    <td class="text-center">
                        <a href="{{ route('admin.servers.view.database', $database->getRelation('server')->id) }}">
                            <button class="action primary">Manage</button>
                        </a>
                    </td>
                </tr>
            @endforeach
        </table>
    </div>
    @if($databases->hasPages())
        <footer class="actions">
            {!! $databases->links('admin.pages') !!}
        </footer>
    @endif
</section>
@endsection
@section('footer-scripts')
    @parent
    <script>
        $('#pNodeId').select2();
    </script>
@endsection
