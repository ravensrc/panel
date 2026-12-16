@extends('layouts.admin')

@section('title')
    {{ $node->name }}
@endsection

@section('content-header')
    <h1>{{ $node->name }}</h1>

@endsection

@section('content')
@include('admin.context')
@php($info = cache('monitor:node:'.$node->id)??[])
<div class="profile">
<div><section class="report"><header><h2>Node telemetry</h2><a href="/admin/health#node-{{ $node->id }}">Diagnostics &rarr;</a></header>
<div class="fact">Endpoint <b>{{ $node->scheme }}://{{ $node->fqdn }}:{{ $node->daemonListen }}</b></div>
<div class="fact">Observed @include('admin.node-status',['sample'=>\ravensrc\Services\Monitor::reading($info)])</div>
<div class="fact">Installed / stable <b data-version>{{ $info['version']??'Unknown' }} / {{ $version->getDaemon()==='error'?'Unknown':$version->getDaemon() }}</b></div>
<div class="fact">System <b data-system>{{ $info['os']??'Unknown' }} &middot; {{ $info['arch']??'Unknown' }}</b></div>
<div class="fact">CPU threads <b data-threads>{{ $info['threads']??'Unknown' }}</b></div>
<p class="caption">{{ $node->description }}</p>
</section></div>
<aside><section class="report"><header><h2>Reserved capacity</h2><a href="{{ route('admin.nodes.view.servers',$node->id) }}">{{ $node->servers_count }} servers</a></header>
@if($node->maintenance_mode)<p>Maintenance enabled</p>@endif
@foreach(['disk','memory'] as $field)
<div class="fact">{{ ucfirst($field) }} <span>{{ $stats[$field]['value'] }} / {{ $stats[$field]['max'] }} MiB</span></div><progress style="width:100%" value="{{ $stats[$field]['percent'] }}" max="100"></progress>
@endforeach
</section>
<details class="report"><summary>Remove node</summary><p>Move or remove all servers before deleting this node. This action is permanent.</p>
<form action="{{ route('admin.nodes.view.delete',$node->id) }}" method="POST">@csrf @method('DELETE')<button type="submit" class="action danger" @disabled($node->servers_count)>Delete node</button></form></details>
</aside></div>
@endsection
