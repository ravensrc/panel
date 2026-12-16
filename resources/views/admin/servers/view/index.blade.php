@extends('layouts.admin')

@section('title')
    Server — {{ $server->name }}
@endsection

@section('content-header')
    <h1>{{ $server->name }}</h1>

@endsection

@section('content')
@include('admin.context')
<div class="profile">
<section class="report"><header><h2>Deployment</h2><a href="/server/{{ config('ravensrc.features.new_server_identifiers')?$server->identifier:$server->uuidShort }}">Open console &rarr;</a></header>
<div class="fact">Application<a href="{{ route('admin.nests.egg.view',$server->egg_id) }}">@if($server->egg->logoUrl())<img class="egg-mark" alt="" src="{{ $server->egg->logoUrl() }}">@endif {{ $server->egg->name }}</a></div>
<div class="fact">Lifecycle <b>{{ ucfirst(str_replace('_',' ',$server->status??'Installed')) }}</b></div>
<div class="fact">Owner<a href="/admin/users/view/{{ $server->owner_id }}">{{ $server->user->username }}</a></div>
<div class="fact">Node<a href="/admin/nodes/view/{{ $server->node_id }}">{{ $server->node->name }}</a></div>
<div class="fact">Address <code>{{ str_contains($server->allocation->ip, ':') ? '[' . $server->allocation->ip . ']' : $server->allocation->ip }}:{{ $server->allocation->port }}@if($server->allocation->ip_alias && $server->allocation->ip_alias !== $server->allocation->ip) ({{ $server->allocation->ip_alias }})@endif</code></div>
<div class="fact">UUID <code>{{ $server->uuid }}</code></div>
<div class="fact">ID / external <code>{{ $server->id }} / {{ $server->external_id??'None' }}</code></div>
</section><section class="report"><header><h2>Resource policy</h2><a href="{{ route('admin.servers.view.build',$server->id) }}">Edit limits</a></header>
@foreach(['memory','disk','cpu'] as $key)<div class="fact">{{ ucfirst($key) }}<b>{{ $server->$key ? $server->$key.($key==='cpu'?'%':' MiB'):'Unlimited' }}</b></div>@endforeach
<div class="fact">Threads <b>{{ $server->threads?:'Automatic' }}</b></div>
<div class="fact">Swap <b>{{ $server->swap===-1?'Unlimited':$server->swap.' MiB' }}</b></div>
<div class="fact">I/O weight <b>{{ $server->io }}</b></div>
</section></div>
@endsection
