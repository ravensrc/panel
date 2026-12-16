@extends('layouts.admin')
@section('title')
    Eggs &rarr; New Egg
@endsection
@section('content-header')
    <h1>New Egg</h1>
@endsection
@section('content')
<form data-setup action="{{ route('admin.nests.egg.new') }}" enctype="multipart/form-data" method="POST">
    <section class="chapter" data-step="Identity">
        <header>
            <h2>Application identity</h2>
        </header>
        <div class="fields">
                    @include('admin.eggs.appearance')
<div class="field">
                        <label for="pName" class="form-label">Name</label>
                        <input type="text" id="pName" name="name" value="{{ old('name') }}" class="control" />
                        <p class="text-muted small">A simple, human-readable name to use as an identifier for this Egg. This is what users will see as their game server type.</p>
                    </div>
                    <div class="field">
                        <label for="pDescription" class="form-label">Description</label>
                        <textarea id="pDescription" name="description" class="control" rows="8">{{ old('description') }}</textarea>
                        <p class="text-muted small">A description of this Egg.</p>
                    </div>
                    <div class="field">
                        <div class="checkbox checkbox-primary">
                            <input id="pForceOutgoingIp" name="force_outgoing_ip" type="checkbox" value="1" {{ \ravensrc\Helpers\Utilities::checked('force_outgoing_ip', 0) }} />
                            <label for="pForceOutgoingIp" class="strong">Force Outgoing IP</label>
                            <p class="text-muted small">
                                Forces all outgoing network traffic to have its Source IP NATed to the IP of the server's primary allocation IP.
                                Required for certain games to work properly when the Node has multiple public IP addresses.
                                <br>
                                <strong>
                                    Enabling this option will disable internal networking for any servers using this egg,
                                    causing them to be unable to internally access other servers on the same node.
                                </strong>
                            </p>
                        </div>
                    </div>
                    </div></section>
<section class="chapter" data-step="Container"><header><h2>Image & entrypoint</h2></header><div class="fields">
<div class="field">
                        <label for="pDockerImages" class="control-label">Docker Images</label>
                        <textarea id="pDockerImages" name="docker_images" rows="4" placeholder="ghcr.io/ravensrc/yolks" class="control">{{ old('docker_images') }}</textarea>
                        <p class="text-muted small">The docker images available to servers using this egg. Enter one per line. Users will be able to select from this list of images if more than one value is provided.</p>
                    </div>
                    <div class="field">
                        <label for="pStartup" class="control-label">Startup Command</label>
                        <textarea id="pStartup" name="startup" class="control" rows="10">{{ old('startup') }}</textarea>
                        <p class="text-muted small">The default startup command that should be used for new servers created with this Egg. You can change this per-server as needed.</p>
                    </div>
                    <div class="field">
                        <label for="pConfigFeatures" class="control-label">Features</label>
                        <div>
                            <select class="control" name="features[]" id="pConfigFeatures" multiple>
                            </select>
                            <p class="text-muted small">Additional features belonging to the egg. Useful for configuring additional panel modifications.</p>
                        </div>
                    </div>
        </div>
    </section>
    <section class="chapter" data-step="Process">
        <header>
            <h2>Boot & shutdown</h2>
        </header>
        <div class="fields">
                    <div class="notice warning">
                        <p>All fields are required unless you select a separate option from the 'Copy Settings From' dropdown, in which case fields may be left blank to use the values from that option.</p>
                    </div>
                    <div class="field">
                        <label for="pConfigFrom" class="form-label">Copy Settings From</label>
                        <select name="config_from" id="pConfigFrom" class="control">
                            <option value="">None</option>
                        @foreach ($eggs as $source)<option value="{{ $source->id }}">{{ $source->name }}</option>@endforeach
                        </select>
                        <p class="text-muted small">If you would like to default to settings from another Egg select it from the dropdown above.</p>
                    </div>
                    <div class="field">
                        <label for="pConfigStop" class="form-label">Stop Command</label>
                        <input type="text" id="pConfigStop" name="config_stop" class="control" value="{{ old('config_stop') }}" />
                        <p class="text-muted small">The command that should be sent to server processes to stop them gracefully. If you need to send a <code>SIGINT</code> you should enter <code>^C</code> here.</p>
                    </div>
                    <div class="field">
                        <label for="pConfigLogs" class="form-label">Log Configuration</label>
                        <textarea data-action="handle-tabs" id="pConfigLogs" name="config_logs" class="control" rows="6">{{ old('config_logs') }}</textarea>
                        <p class="text-muted small">This should be a JSON representation of where log files are stored, and whether or not the daemon should be creating custom logs.</p>
                    </div>
                    <div class="field">
                        <label for="pConfigFiles" class="form-label">Configuration Files</label>
                        <textarea data-action="handle-tabs" id="pConfigFiles" name="config_files" class="control" rows="6">{{ old('config_files') }}</textarea>
                        <p class="text-muted small">This should be a JSON representation of configuration files to modify and what parts should be changed.</p>
                    </div>
                    <div class="field">
                        <label for="pConfigStartup" class="form-label">Start Configuration</label>
                        <textarea data-action="handle-tabs" id="pConfigStartup" name="config_startup" class="control" rows="6">{{ old('config_startup') }}</textarea>
                        <p class="text-muted small">This should be a JSON representation of what values the daemon should be looking for when booting a server to determine completion.</p>
                    </div>
        </div>

    </section>
<footer class="commit">
            {!! csrf_field() !!}
            <button type="submit" class="action primary">Create</button>
        </footer>
</form>
@endsection
@section('footer-scripts')
    @parent
    {!! Theme::js('vendor/lodash/lodash.js') !!}
    <script>
    $(document).ready(function() {
        $('#pConfigFrom').select2();
    });
    $('textarea[data-action="handle-tabs"]').on('keydown', function(event) {
        if (event.keyCode === 9) {
            event.preventDefault();

            var curPos = $(this)[0].selectionStart;
            var prepend = $(this).val().substr(0, curPos);
            var append = $(this).val().substr(curPos);

            $(this).val(prepend + '    ' + append);
        }
    });
    $('#pConfigFeatures').select2({
        tags: true,
        selectOnClose: false,
        tokenSeparators: [',', ' '],
    });
    </script>
@endsection
