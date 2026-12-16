@extends('layouts.admin')
@section('title')
    Server — {{ $server->name }}: Manage
@endsection
@section('content-header')
    <h1>{{ $server->name }}</h1>
@endsection
@section('content')
    @include('admin.context')
    <div class="operations">
    <section class="chapter caution">
        <header>
            <h2>Reinstall Server</h2>
        </header>
        <div class="fields">
            <p>This will reinstall the server with the assigned service scripts. <strong>Danger!</strong> This could overwrite server data.</p>
        </div>
        <footer class="actions">
            @if(! $server->canBeReinstalled())
                <button class="action danger disabled">Reinstall Server</button>
                <p style="padding-top: 1rem;">This server is set to skip its install script. Disable "Skip Egg Install Script" on the startup page to reinstall it.</p>
            @elseif($server->isInstalled())
                <form action="{{ route('admin.servers.view.manage.reinstall', $server->id) }}" method="POST">
                    {!! csrf_field() !!}
                    <button type="submit" class="action danger">Reinstall Server</button>
                </form>
            @else
                <button class="action danger disabled">Server Must Install Properly to Reinstall</button>
            @endif
        </footer>
    </section>
    <section class="chapter">
        <header>
            <h2>Install Status</h2>
        </header>
        <div class="fields">
            <p>If you need to change the install status from uninstalled to installed, or vice versa, you may do so with the button below.</p>
        </div>
        <footer class="actions">
            <form action="{{ route('admin.servers.view.manage.toggle', $server->id) }}" method="POST">
                {!! csrf_field() !!}
                <button type="submit" class="action primary">Toggle Install Status</button>
            </form>
        </footer>
    </section>
@if(! $server->isSuspended())
        <section class="chapter">
            <header>
                <h2>Suspend Server</h2>
            </header>
            <div class="fields">
                <p>This will suspend the server, stop any running processes, and immediately block the user from being able to access their files or otherwise manage the server through the panel or API.</p>
            </div>
            <footer class="actions">
                <form action="{{ route('admin.servers.view.manage.suspension', $server->id) }}" method="POST">
                    {!! csrf_field() !!}
                    <input type="hidden" name="action" value="suspend" />
                    <button type="submit" class="action warning @if(! is_null($server->transfer)) disabled @endif">Suspend Server</button>
                </form>
            </footer>
        </section>
@else
        <section class="chapter">
            <header>
                <h2>Unsuspend Server</h2>
            </header>
            <div class="fields">
                <p>This will unsuspend the server and restore normal user access.</p>
            </div>
            <footer class="actions">
                <form action="{{ route('admin.servers.view.manage.suspension', $server->id) }}" method="POST">
                    {!! csrf_field() !!}
                    <input type="hidden" name="action" value="unsuspend" />
                    <button type="submit" class="action primary">Unsuspend Server</button>
                </form>
            </footer>
        </section>
@endif
@if(is_null($server->transfer))
        <section class="chapter">
            <header>
                <h2>Transfer Server</h2>
            </header>
            <div class="fields">
                <p>
                    Transfer this server to another node connected to this panel.
                    <strong>Warning!</strong> This feature has not been fully tested and may have bugs.
                </p>
            </div>
            <footer class="actions">
                @if($canTransfer)
                    <button class="action primary" data-open data-target="#transferServerModal">Transfer Server</button>
                @else
                    <button class="action primary disabled">Transfer Server</button>
                    <p style="padding-top: 1rem;">Transferring a server requires more than one node to be configured on your panel.</p>
                @endif
            </footer>
        </section>
@else
        <section class="chapter">
            <header>
                <h2>Transfer Server</h2>
            </header>
            <div class="fields">
                <p>
                    This server is currently being transferred to another node.
                    Transfer was initiated at <strong>{{ $server->transfer->created_at }}</strong>
                </p>
            </div>
            <footer class="actions">
                <button class="action primary disabled">Transfer Server</button>
            </footer>
        </section>
@endif
    </div>
    <dialog class="drawer" id="transferServerModal">
        <form action="{{ route('admin.servers.view.manage.transfer', $server->id) }}" method="POST">
            <header>
                <button type="button" class="close" data-close aria-label="Close"><i class="ui-icon i-x" aria-hidden="true"></i></button>
                <h4 class="modal-title">Transfer Server</h4>
            </header>
            <div class="fields">
                    <div class="field wide">
                        <label for="pNodeId">Node</label>
                        <select name="node_id" id="pNodeId" class="control">
                            @foreach($locations as $location)
                                <optgroup label="{{ $location->long }} ({{ $location->short }})">
                                    @foreach($location->nodes as $node)
                                        @if($node->id != $server->node_id)
                                            <option value="{{ $node->id }}"
                                                    @if($location->id === old('location_id')) selected @endif
                                            >{{ $node->name }}</option>
                                        @endif
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <p class="small text-muted">The node which this server will be transferred to.</p>
                    </div>
                    <div class="field wide">
                        <label for="pAllocation">Default Allocation</label>
                        <select name="allocation_id" id="pAllocation" class="control"></select>
                        <p class="small text-muted">The main allocation that will be assigned to this server.</p>
                    </div>
                    <div class="field wide">
                        <label for="pAllocationAdditional">Additional Allocation(s)</label>
                        <select name="allocation_additional[]" id="pAllocationAdditional" class="control" multiple></select>
                        <p class="small text-muted">Additional allocations to assign to this server on creation.</p>
                    </div>
            </div>
            <footer class="actions">
                {!! csrf_field() !!}
                <button type="button" class="action secondary" data-close>Cancel</button>
                <button type="submit" class="action primary">Confirm</button>
            </footer>
        </form>
    </dialog>
@endsection
@section('footer-scripts')
    @parent
    {!! Theme::js('vendor/lodash/lodash.js') !!}

    @if($canTransfer)
        {!! Theme::js('js/admin/server/transfer.js') !!}
    @endif
@endsection
