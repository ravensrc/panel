@extends('layouts.admin')
@section('title','Database hosts')
@section('content-header')
<h1>Database hosts <small>{{ count($hosts) }}</small></h1>
@endsection
@section('content')
<section class="register">
<div class="controls">
<div class="tools"><input class="control" type="search" data-find aria-label="Filter Database hosts" placeholder="Filter Database hosts"><output></output></div>
<button class="action primary" data-open data-target="#newHostModal">Add host</button>
</div>
<div class="scroll"><table class="records"><thead><tr><th>Host</th><th>Connection</th><th>Databases</th><th>Node</th></tr></thead><tbody>
@forelse($hosts as $host)
<tr>
<td><a href="/admin/databases/view/{{ $host->id }}">{{ $host->name }}</a><small>Host #{{ $host->id }}</small></td>
<td><small>{{ $host->username }}</small>{{ $host->host }}:{{ $host->port }}</td>
<td>{{ $host->databases_count }} databases</td>
<td>@if($host->node)<a href="/admin/nodes/view/{{ $host->node->id }}">{{ $host->node->name }}</a>@else No linked node @endif</td>
</tr>
@empty
<tr class="blank"><td colspan="4"><i class="ui-icon i-search"></i>
<p class="caption">No database hosts to display.</p>
</td></tr>
@endforelse
</tbody></table></div>
</section>
<dialog class="drawer" id="newHostModal">
    <form action="{{ route('admin.databases') }}" method="POST">
        <header>
            <button type="button" class="close" data-close aria-label="Close"><i class="ui-icon i-x" aria-hidden="true"></i></button>
            <h4 class="modal-title">Create New Database Host</h4>
        </header>
        <div class="fields">
            <div class="field">
                <label for="pName" class="form-label">Name</label>
                <input type="text" name="name" id="pName" class="control" />
                <p class="text-muted small">A short identifier used to distinguish this location from others. Must be between 1 and 60 characters, for example, <code>us.nyc.lvl3</code>.</p>
            </div>
                    <label for="pHost" class="form-label">Host</label>
                    <input type="text" name="host" id="pHost" class="control" />
                    <p class="text-muted small">The IP address or FQDN that should be used when attempting to connect to this MySQL host <em>from the panel</em> to add new databases.</p>
                    <label for="pPort" class="form-label">Port</label>
                    <input type="text" name="port" id="pPort" class="control" value="3306"/>
                    <p class="text-muted small">The port that MySQL is running on for this host.</p>
                    <label for="pUsername" class="form-label">Username</label>
                    <input type="text" name="username" id="pUsername" class="control" />
                    <p class="text-muted small">The username of an account that has enough permissions to create new users and databases on the system.</p>
                    <label for="pPassword" class="form-label">Password</label>
                    <input type="password" name="password" id="pPassword" class="control" />
                    <p class="text-muted small">The password to the account defined.</p>
            <div class="field">
                <label for="pNodeId" class="form-label">Linked Node</label>
                <select name="node_id" id="pNodeId" class="control">
                    <option value="">None</option>
                    @foreach($locations as $location)
                        <optgroup label="{{ $location->short }}">
                            @foreach($location->nodes as $node)
                                <option value="{{ $node->id }}">{{ $node->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <p class="text-muted small">This setting does nothing other than default to this database host when adding a database to a server on the selected node.</p>
            </div>
        </div>
        <footer class="actions">
            <p class="text-danger small text-left">The account defined for this database host <strong>must</strong> have the <code>WITH GRANT OPTION</code> permission. If the defined account does not have this permission requests to create databases <em>will</em> fail. <strong>Do not use the same account details for MySQL that you have defined for this panel.</strong></p>
            {!! csrf_field() !!}
            <button type="button" class="action secondary" data-close>Cancel</button>
            <button type="submit" class="action primary">Create</button>
        </footer>
    </form>
</dialog>
@endsection
@section('footer-scripts')
    @parent
    <script>
        $('#pNodeId').select2({dropdownParent: $('#newHostModal')});
    </script>
@endsection
