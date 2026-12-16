@extends('layouts.admin')
@section('title')
    Server — {{ $server->name }}: Startup
@endsection
@section('content-header')
    <h1>{{ $server->name }}</h1>
@endsection
@section('content')
@include('admin.context')
<form action="{{ route('admin.servers.view.startup', $server->id) }}" method="POST">
    <section class="chapter">
        <header>
            <h2>Launch command</h2>
        </header>
        <div class="fields">
            <label for="pStartup" class="form-label">Startup Command</label>
            <input id="pStartup" name="startup" class="control" type="text" value="{{ old('startup', $server->startup) }}" />
            <p class="small text-muted">Edit your server's startup command here. The following variables are available by default: <code>@{{SERVER_MEMORY}}</code>, <code>@{{SERVER_IP}}</code>, and <code>@{{SERVER_PORT}}</code>.</p>
        </div>
        <div class="fields">
            <label for="pDefaultStartupCommand" class="form-label">Default Service Start Command</label>
            <input id="pDefaultStartupCommand" class="control" type="text" readonly />
        </div>

    </section>
    <section class="chapter">
        <header>
            <h2>Application template</h2>
        </header>
        <div class="fields">
                <p class="small text-danger">
                    Changing any of the below values will result in the server processing a re-install command. The server will be stopped and will then proceed.
                    If you would like the service scripts to not run, ensure the box is checked at the bottom.
                </p>
                <p class="small text-danger">
                    <strong>This is a destructive operation in many cases. This server will be stopped immediately in order for this action to proceed.</strong>
                </p>
            <div class="field wide">
                <label for="pEggId">Egg</label>
                <select name="egg_id" id="pEggId" class="control">
                    @foreach ($eggs as $egg)
                        <option data-logo="{{ $egg->logoUrl() }}" value="{{ $egg->id }}" @selected(old('egg_id', $server->egg_id ?? null) == $egg->id)>{{ $egg->name }}</option>
                    @endforeach
                </select>
                <p class="small text-muted">Select the Egg that will provide processing data for this server.</p>
            </div>
            <div class="field wide">
                <div class="checkbox checkbox-primary">
                    <input id="pSkipScripting" name="skip_scripts" type="checkbox" value="1" @if($server->skip_scripts) checked @endif />
                    <label for="pSkipScripting" class="strong">Skip Egg Install Script</label>
                </div>
                <p class="small text-muted">If the selected Egg has an install script attached to it, the script will run during install. If you would like to skip this step, check this box.</p>
            </div>
        </div>
    </section>
    <section class="chapter">
        <header>
            <h2>Container image</h2>
        </header>
        <div class="fields">
            <div class="field">
                <label for="pDockerImage">Image</label>
                <select id="pDockerImage" name="docker_image" class="control"></select>
                <input id="pDockerImageCustom" name="custom_docker_image" value="{{ old('custom_docker_image') }}" class="control" placeholder="Or enter a custom image..." style="margin-top:1rem"/>
                <p class="small text-muted">This is the Docker image that will be used to run this server. Select an image from the dropdown or enter a custom image in the text field above.</p>
            </div>
        </div>
    </section>
    <section class="chapter"><header><h2>Environment</h2></header><div class="fields" id="appendVariablesTo"></div></section>
<footer class="commit">
            {!! csrf_field() !!}
            <button type="submit" class="action primary">Save Modifications</button>
        </footer>
</form>
@endsection
@section('footer-scripts')
    @parent
    {!! Theme::js('vendor/lodash/lodash.js') !!}
    <script>
    function escapeHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    $(document).ready(function () {
        $('#pEggId').select2({placeholder: 'Select an egg'}).on('change', function () {
            var selectedEgg = _.isNull($(this).val()) ? $(this).find('option').first().val() : $(this).val();
            var objectChain = _.get(ravensrc.eggs, selectedEgg);

            const images = _.get(objectChain, 'docker_images', [])
            $('#pDockerImage').html('');
            const keys = Object.keys(images);
            for (let i = 0; i < keys.length; i++) {
                let opt = document.createElement('option');
                opt.value = images[keys[i]];
                opt.innerText = keys[i] + " (" + images[keys[i]] + ")";
                if (objectChain.id === parseInt(ravensrc.server.egg_id) && ravensrc.server.image == opt.value) {
                    opt.selected = true
                }
                $('#pDockerImage').append(opt);
            }
            $('#pDockerImage').on('change', function () {
                $('#pDockerImageCustom').val('');
            })

            if (objectChain.id === parseInt(ravensrc.server.egg_id)) {
                if ($('#pDockerImage').val() != ravensrc.server.image) {
                    $('#pDockerImageCustom').val(ravensrc.server.image);
                }
            }

            if (!_.get(objectChain, 'startup', false)) {
                $('#pDefaultStartupCommand').val('');
            } else {
                $('#pDefaultStartupCommand').val(_.get(objectChain, 'startup'));
            }

            $('#appendVariablesTo').html('');
            $.each(_.get(objectChain, 'variables', []), function (i, item) {
                var setValue = _.get(ravensrc.server_variables, item.env_variable, item.default_value);
                var isRequired = (item.required === 1) ? '<span class="label label-danger">Required</span> ' : '';
                var dataAppend = '<div class="field"><label>' + isRequired + escapeHtml(item.name) +
                    '<input name="environment[' + escapeHtml(item.env_variable) + ']" id="egg_variable_' + escapeHtml(item.env_variable) + '"></label><p>' +
                    escapeHtml(item.description) + '</p><code>' + escapeHtml(item.env_variable) + ' &middot; ' + escapeHtml(item.rules) + '</code></div>';
                $('#appendVariablesTo').append(dataAppend).find('#egg_variable_' + item.env_variable).val(setValue);
            });
        });
        $('#pEggId').change();
    });
    </script>
@endsection
