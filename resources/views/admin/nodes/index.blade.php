@extends('layouts.admin')
@section('title','Nodes')
@section('content-header')
<h1>Nodes <small>{{ $nodes->total() }}</small></h1>

@endsection
@section('content')
<section class="register node-register">
<div class="controls">
<form class="tools" method="get"><input class="control" type="search" aria-label="Search Nodes" name="filter[name]" value="{{ request('filter')['name']??'' }}" placeholder="Search by name"><button class="action secondary">Search</button>@if(request('filter'))<a href="{{ url()->current() }}">Reset</a>@endif</form>
<a class="action primary" href="/admin/nodes/new">Create node</a>
</div>
<div class="scroll"><table class="records"><thead><tr><th>Endpoint</th><th>Wings</th><th>Servers</th><th>Memory</th><th>Disk</th><th>CPU</th></tr></thead><tbody>
@forelse($nodes as $node)
@php($sample = \ravensrc\Services\Monitor::reading(cache('monitor:node:'.$node->id)))
<tr>
<td><i class="ui-icon i-network"></i> <a href="/admin/nodes/view/{{ $node->id }}">{{ $node->name }}</a><small>{{ $node->location->short }} &middot; {{ $node->fqdn }}</small></td>

<td><a href="/admin/health#node-{{ $node->id }}">@include('admin.node-status', ['directory'=>true])</a><small>{{ $node->scheme==='https'?'TLS':'HTTP' }} &middot; {{ $node->public?'Public':'Private' }}</small></td>

<td><a href="{{ route('admin.nodes.view.servers',$node) }}"><i class="ui-icon i-server"></i> {{ $node->servers_count }} servers</a></td>

@foreach(['memory','disk'] as $field)<td class="{{ $field }}"><i class="ui-icon i-{{ $field==='memory'?'memory-stick':'hard-drive' }}"></i> <progress value="{{ $node->{'servers_sum_'.$field}??0 }}" aria-label="{{ $field }} allocated" max="{{ max(1,$node->$field) }}"></progress><span>{{ round(($node->{'servers_sum_'.$field}??0)/1024,1) }} / {{ round($node->$field/1024,1) }} GiB</span></td>
@endforeach
<td class="cpu"><i class="ui-icon i-cpu"></i> {{ $node->servers_sum_cpu??0 }}%<small>Allocated</small></td>
</tr>
@empty
<tr class="blank"><td colspan="6"><i class="ui-icon i-search"></i>
<p class="caption">No nodes to display.</p>
</td></tr>
@endforelse
</tbody></table></div>
</section>
{{ $nodes->withQueryString()->links('admin.pages') }}
@endsection
