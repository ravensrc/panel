@extends('layouts.admin')
@section('title')
    Eggs &rarr; Egg: {{ $egg->name }} &rarr; Install Script
@endsection
@section('content-header')
    <h1>{{ $egg->name }}</h1>
@endsection
@section('content')
@include('admin.context')
<form action="{{ route('admin.nests.egg.scripts', $egg->id) }}" method="POST">
    <section class="chapter">
        <header>
            <h2>Installer</h2>
        </header>
        @if(! is_null($egg->copyFrom))
            <div class="fields">
                <div class="callout callout-warning">
                    This service option is copying installation scripts and container options from <a href="{{ route('admin.nests.egg.view', $egg->copyFrom->id) }}">{{ $egg->copyFrom->name }}</a>. Any changes you make to this script will not apply unless you select "None" from the dropdown box below.
                </div>
            </div>
        @endif
        <div class="fields">
            <div id="editor_install" style="height:300px">{{ $egg->script_install }}</div>
        </div>
        <div class="fields">
                <div class="field">
                    <label class="control-label">Copy Script From</label>
                    <select id="pCopyScriptFrom" name="copy_script_from">
                        <option value="">None</option>
                        @foreach($copyFromOptions as $opt)
                            <option value="{{ $opt->id }}" {{ $egg->copy_script_from !== $opt->id ?: 'selected' }}>{{ $opt->name }}</option>
                        @endforeach
                    </select>
                    <p class="text-muted small">If selected, script above will be ignored and script from selected option will be used in place.</p>
                </div>
                <div class="field">
                    <label class="control-label">Script Container</label>
                    <input type="text" name="script_container" class="control" value="{{ $egg->script_container }}" />
                    <p class="text-muted small">Docker container to use when running this script for the server.</p>
                </div>
                <div class="field">
                    <label class="control-label">Script Entrypoint Command</label>
                    <input type="text" name="script_entry" class="control" value="{{ $egg->script_entry }}" />
                    <p class="text-muted small">The entrypoint command to use for this script.</p>
                </div>
                <div class="text-muted">
                    The following service options rely on this script:
                    @if(count($relyOnScript) > 0)
                        @foreach($relyOnScript as $rely)
                            <a href="{{ route('admin.nests.egg.view', $rely->id) }}">
                                <code>{{ $rely->name }}</code>@if(!$loop->last),&nbsp;@endif
                            </a>
                        @endforeach
                    @else
                        <em>none</em>
                    @endif
                </div>
        </div>
        <footer class="actions">
            {!! csrf_field() !!}
            <textarea name="script_install" class="hidden"></textarea>
            <button type="submit" name="_method" value="PATCH" class="action primary">Save</button>
        </footer>
    </section>
</form>
@endsection
@section('footer-scripts')
    @parent
    {!! Theme::js('vendor/ace/ace.js') !!}
    {!! Theme::js('vendor/ace/ext-modelist.js') !!}
    <script>
    $(document).ready(function () {
        $('#pCopyScriptFrom').select2();

        const InstallEditor = ace.edit('editor_install');
        const Modelist = ace.require('ace/ext/modelist')

        InstallEditor.setTheme('ace/theme/chrome');
        InstallEditor.getSession().setMode('ace/mode/sh');
        InstallEditor.getSession().setUseWrapMode(true);
        InstallEditor.setShowPrintMargin(false);

        $('form').on('submit', function (e) {
            $('textarea[name="script_install"]').val(InstallEditor.getValue());
        });
    });
    </script>

@endsection
