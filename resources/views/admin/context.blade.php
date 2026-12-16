@php
    if (request()->routeIs('admin.servers.*')) {
        $resource = $server;
        $prefix = 'admin.servers.view';
        $links = [''=>'Summary'] + ($server->isInstalled() ? [
            '.details'=>'Identity', '.build'=>'Resources', '.startup'=>'Runtime',
            '.database'=>'Databases', '.mounts'=>'Mounts',
        ] : []) + ['.manage'=>'Operations','.delete'=>'Remove'];
    } elseif (request()->routeIs('admin.nodes.*')) {
        $resource = $node;
        $prefix = 'admin.nodes.view';
        $links = [''=>'Summary','.settings'=>'Settings','.configuration'=>'Pairing','.allocation'=>'Ports','.servers'=>'Servers'];
    } else {
        $resource = $egg;
        $prefix = 'admin.nests.egg';
        $links = ['.view'=>'Definition','.variables'=>'Variables','.scripts'=>'Installer'];
    }
@endphp
<nav class="context" aria-label="Resource sections">
    @foreach($links as $suffix=>$caption)
        <a href="{{ route($prefix.$suffix, $resource->id) }}" @if(request()->routeIs($prefix.$suffix)) aria-current="page" @endif>{{ $caption }}</a>
    @endforeach
    @if($prefix==='admin.servers.view')
        <a href="/server/{{ config('ravensrc.features.new_server_identifiers')?$server->identifier:$server->uuidShort }}" target="_blank" rel="noopener">Console <i class="ui-icon i-external-link"></i></a>
    @endif
</nav>
