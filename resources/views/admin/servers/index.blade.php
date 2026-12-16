@extends('layouts.admin')
@section('title','Servers')
@section('content-header')
<h1>Servers <small>{{ $servers->total() }}</small></h1>

@endsection
@section('content')
<section class="register">
<div class="controls">
<form class="tools" method="get"><input class="control" type="search" aria-label="Search Servers" name="filter[*]" value="{{ request('filter')['*']??'' }}" placeholder="Search servers"><button class="action secondary">Search</button>@if(request('filter'))<a href="{{ url()->current() }}">Reset</a>@endif</form>
<a class="action primary" href="/admin/servers/new">Create server</a>
</div>
<div class="scroll"><table class="records"><thead><tr><th>Server</th><th>Owner</th><th>Network</th><th>State</th><th>Access</th></tr></thead><tbody>
@forelse($servers as $server)
@php($sample = cache('monitor:node:'.$server->node_id))
<tr>
<td><div class="person">@if($server->egg->logoUrl())<img src="{{ $server->egg->logoUrl() }}" alt="" class="egg-mark">@endif<div><a href="/admin/servers/view/{{ $server->id }}">{{ $server->name }}</a><small>{{ $server->egg->name }} &middot; {{ $server->uuidShort }}</small></div></div></td>

<td><a href="/admin/users/view/{{ $server->owner_id }}">{{ $server->user->username }}</a></td>

<td><a href="/admin/nodes/view/{{ $server->node_id }}">{{ $server->node->name }}</a><small>{{ $server->allocation->alias ?: $server->allocation->ip }}:{{ $server->allocation->port }}</small></td>

<td><span class="signal">{{ ucfirst(str_replace('_',' ',$server->status??(($sample&&time()-$sample['at']<=300?$sample['states'][$server->uuid]??null:null)??'Unknown'))) }}</span></td>

<td><a href="/server/{{ config('ravensrc.features.new_server_identifiers')?$server->identifier:$server->uuidShort }}">Console &rarr;</a></td></tr>
@empty
<tr class="blank"><td colspan="5"><i class="ui-icon i-search"></i>
<p class="caption">No servers to display.</p>
</td></tr>
@endforelse
</tbody></table></div>
</section>
{{ $servers->withQueryString()->links('admin.pages') }}
@endsection
