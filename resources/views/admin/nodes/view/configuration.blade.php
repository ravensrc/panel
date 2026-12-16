@extends('layouts.admin')
@section('title')
    {{ $node->name }}: Configuration
@endsection
@section('content-header')
    <h1>{{ $node->name }}</h1>
@endsection
@section('content')
@include('admin.context')
<section class="chapter">
    <header>
        <h2>Pair with a token</h2>
    </header>
    <div class="fields">
        <p class="text-muted small">
            Use the button below to generate a custom deployment command that can be used to configure
            wings on the target server with a single command.
        </p>
    </div>
    <footer class="actions">
        <button type="button" id="configTokenBtn" class="action secondary" style="width:100%;">Generate Token</button>
    </footer>
</section>
<section class="chapter">
    <header>
        <h2>Manual setup</h2>
    </header>
    <div class="fields">
        <details class="wide"><summary>Reveal private configuration</summary><pre>{{ $node->getYamlConfiguration() }}</pre></details>
    </div>
    <footer class="actions">
        <p >This file should be placed in your daemon's root directory (usually <code>/etc/ravensrc</code>) in a file called <code>config.yml</code>.</p>
    </footer>
</section>
@endsection
@section('footer-scripts')
    @parent
    <script>
    $('#configTokenBtn').on('click', function (event) {
        $.ajax({
            method: 'POST',
            url: '{{ route('admin.nodes.view.configuration.token', $node->id) }}',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        }).done(function (data) {
            ravenPrompt({
                type: 'success',
                title: 'Token created.',
                text: 'cd /etc/ravensrc && sudo wings configure --panel-url {{ config('app.url') }} --token ' + data.token + ' --node ' + data.node,
                html: true
            })
        }).fail(function () {
            ravenPrompt({
                title: 'Error',
                text: 'Something went wrong creating your token.',
                type: 'error'
            });
        });
    });
    </script>
@endsection
