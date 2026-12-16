@extends('layouts.admin')
@section('title')
    {{ $node->name }}: Settings
@endsection
@section('content-header')
    <h1>{{ $node->name }}</h1>
@endsection
@section('content')
@include('admin.context')
<form action="{{ route('admin.nodes.view.settings', $node->id) }}" method="POST">
    <section class="chapter">
        <header>
            <h2>Connection & visibility</h2>
        </header>
        <div class="fields">
            <div class="field">
                <label for="name" class="control-label">Node Name</label>
                <div>
                    <input type="text" autocomplete="off" name="name" class="control" value="{{ old('name', $node->name) }}" />
                    <p class="text-muted"><small>Character limits: <code>a-zA-Z0-9_.-</code> and <code>[Space]</code> (min 1, max 100 characters).</small></p>
                </div>
            </div>
            <div class="field">
                <label for="description" class="control-label">Description</label>
                <div>
                    <textarea name="description" id="description" rows="4" class="control">{{ $node->description }}</textarea>
                </div>
            </div>
            <div class="field">
                <label for="name" class="control-label">Location</label>
                <div>
                    <select name="location_id" class="control">
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}" {{ (((int) old('location_id', $node->location_id)) === $location->id) ? 'selected' : '' }}>{{ $location->long }} ({{ $location->short }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="field">
                <label for="public" class="control-label">Allow Automatic Allocation <sup><a data-tip data-placement="top" title="Allow automatic allocation to this Node?">?</a></sup></label>
                <div>
                    <input type="radio" name="public" value="1" {{ (old('public', $node->public)) ? 'checked' : '' }} id="public_1" checked> <label for="public_1" style="padding-left:5px;">Yes</label><br />
                    <input type="radio" name="public" value="0" {{ (old('public', $node->public)) ? '' : 'checked' }} id="public_0"> <label for="public_0" style="padding-left:5px;">No</label>
                </div>
            </div>
            <div class="field">
                <label for="fqdn" class="control-label">Fully Qualified Domain Name</label>
                <div>
                    <input type="text" autocomplete="off" name="fqdn" class="control" value="{{ old('fqdn', $node->fqdn) }}" />
                </div>
                <p class="text-muted"><small>Please enter domain name (e.g <code>node.example.com</code>) to be used for connecting to the daemon. An IP address may only be used if you are not using SSL for this node.
                        <a tabindex="0" data-hint data-trigger="focus" title="Why do I need a FQDN?" data-content="In order to secure communications between your server and this node we use SSL. We cannot generate a SSL certificate for IP Addresses, and as such you will need to provide a FQDN.">Why?</a>
                    </small></p>
            </div>
            <div class="field">
                <label class="form-label"><span class="label label-warning"><i class="ui-icon i-power"></i></span> Communicate Over SSL</label>
                <div>
                    <div class="radio radio-success radio-inline">
                        <input type="radio" id="pSSLTrue" value="https" name="scheme" {{ (old('scheme', $node->scheme) === 'https') ? 'checked' : '' }}>
                        <label for="pSSLTrue"> Use SSL Connection</label>
                    </div>
                    <div class="radio radio-danger radio-inline">
                        <input type="radio" id="pSSLFalse" value="http" name="scheme" {{ (old('scheme', $node->scheme) !== 'https') ? 'checked' : '' }}>
                        <label for="pSSLFalse"> Use HTTP Connection</label>
                    </div>
                </div>
                <p class="text-muted small">In most cases you should select to use a SSL connection. If using an IP Address or you do not wish to use SSL at all, select a HTTP connection.</p>
            </div>
            <div class="field">
                <label class="form-label"><span class="label label-warning"><i class="ui-icon i-power"></i></span> Behind Proxy</label>
                <div>
                    <div class="radio radio-success radio-inline">
                        <input type="radio" id="pProxyFalse" value="0" name="behind_proxy" {{ (old('behind_proxy', $node->behind_proxy) == false) ? 'checked' : '' }}>
                        <label for="pProxyFalse"> Not Behind Proxy </label>
                    </div>
                    <div class="radio radio-info radio-inline">
                        <input type="radio" id="pProxyTrue" value="1" name="behind_proxy" {{ (old('behind_proxy', $node->behind_proxy) == true) ? 'checked' : '' }}>
                        <label for="pProxyTrue"> Behind Proxy </label>
                    </div>
                </div>
                <p class="text-muted small">If you are running the daemon behind a proxy such as Cloudflare, select this to have the daemon skip looking for certificates on boot.</p>
            </div>
            <div class="field">
                <label class="form-label"><span class="label label-warning"><i class="ui-icon i-settings"></i></span> Maintenance Mode</label>
                <div>
                    <div class="radio radio-success radio-inline">
                        <input type="radio" id="pMaintenanceFalse" value="0" name="maintenance_mode" {{ (old('maintenance_mode', $node->maintenance_mode) == false) ? 'checked' : '' }}>
                        <label for="pMaintenanceFalse"> Disabled</label>
                    </div>
                    <div class="radio radio-warning radio-inline">
                        <input type="radio" id="pMaintenanceTrue" value="1" name="maintenance_mode" {{ (old('maintenance_mode', $node->maintenance_mode) == true) ? 'checked' : '' }}>
                        <label for="pMaintenanceTrue"> Enabled</label>
                    </div>
                </div>
                <p class="text-muted small">If the node is marked as 'Under Maintenance' users won't be able to access servers that are on this node.</p>
            </div>
        </div>
    </section>
    <section class="chapter">
        <header>
            <h2>Allocation Limits</h2>
        </header>
        <div class="fields">
                    <div class="field">
                        <label for="memory" class="control-label">Total Memory</label>
                        <div class="input-group">
                            <input type="text" name="memory" class="control" data-multiplicator="true" value="{{ old('memory', $node->memory) }}"/>
                            <span class="input-group-addon">MiB</span>
                        </div>
                    </div>
                    <div class="field">
                        <label for="memory_overallocate" class="control-label">Overallocate</label>
                        <div class="input-group">
                            <input type="text" name="memory_overallocate" class="control" value="{{ old('memory_overallocate', $node->memory_overallocate) }}"/>
                            <span class="input-group-addon">%</span>
                        </div>
                    </div>
                <p class="text-muted small">Enter the total amount of memory available on this node for allocation to servers. You may also provide a percentage that can allow allocation of more than the defined memory.</p>
                    <div class="field">
                        <label for="disk" class="control-label">Disk Space</label>
                        <div class="input-group">
                            <input type="text" name="disk" class="control" data-multiplicator="true" value="{{ old('disk', $node->disk) }}"/>
                            <span class="input-group-addon">MiB</span>
                        </div>
                    </div>
                    <div class="field">
                        <label for="disk_overallocate" class="control-label">Overallocate</label>
                        <div class="input-group">
                            <input type="text" name="disk_overallocate" class="control" value="{{ old('disk_overallocate', $node->disk_overallocate) }}"/>
                            <span class="input-group-addon">%</span>
                        </div>
                    </div>
                <p class="text-muted small">Enter the total amount of disk space available on this node for server allocation. You may also provide a percentage that will determine the amount of disk space over the set limit to allow.</p>
        </div>
    </section>
    <section class="chapter">
        <header>
            <h2>Wings service</h2>
        </header>
        <div class="fields">
            <div class="field">
                <label for="disk_overallocate" class="control-label">Maximum Web Upload Filesize</label>
                <div class="input-group">
                    <input type="text" name="upload_size" class="control" value="{{ old('upload_size', $node->upload_size) }}"/>
                    <span class="input-group-addon">MiB</span>
                </div>
                <p class="text-muted"><small>Enter the maximum size of files that can be uploaded through the web-based file manager.</small></p>
            </div>
                    <div class="field">
                        <label for="daemonListen" class="control-label"><span class="label label-warning"><i class="ui-icon i-power"></i></span> Daemon Port</label>
                        <div>
                            <input type="text" name="daemonListen" class="control" value="{{ old('daemonListen', $node->daemonListen) }}"/>
                        </div>
                    </div>
                    <div class="field">
                        <label for="daemonSFTP" class="control-label"><span class="label label-warning"><i class="ui-icon i-power"></i></span> Daemon SFTP Port</label>
                        <div>
                            <input type="text" name="daemonSFTP" class="control" value="{{ old('daemonSFTP', $node->daemonSFTP) }}"/>
                        </div>
                    </div>
                        <p class="text-muted"><small>The daemon runs its own SFTP management container and does not use the SSHd process on the main physical server. <Strong>Do not use the same port that you have assigned for your physical server's SSH process.</strong></small></p>
        </div>
    </section>
    <section class="chapter">
        <header>
            <h2>Apply to node</h2>
        </header>
        <div class="fields">
            <div class="field">
                <div>
                    <input type="checkbox" name="reset_secret" id="reset_secret" /> <label for="reset_secret" class="control-label">Reset Daemon Master Key</label>
                </div>
                <p class="text-muted"><small>Resetting the daemon master key will void any request coming from the old key. This key is used for all sensitive operations on the daemon including server creation and deletion. We suggest changing this key regularly for security.</small></p>
            </div>
        </div>
        <footer class="actions">
            {!! method_field('PATCH') !!}
            {!! csrf_field() !!}
            <button type="submit" class="action primary">Save Changes</button>
        </footer>
    </section>
</form>
@endsection
@section('footer-scripts')
    @parent
    <script>

    $('select[name="location_id"]').select2();
    </script>
@endsection
