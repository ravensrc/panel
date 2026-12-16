<div class="capacity">
<div><a href="{{ route('admin.nodes.view',$node) }}">{{ $node->name }}</a>
@include('admin.node-status')</div>
@foreach(['memory'=>'Memory','disk'=>'Disk'] as $field=>$label)
@php($used = $node->{'servers_sum_'.$field} ?? 0)
<div class="{{ $field }}"><small><i class="ui-icon i-{{ $field==='memory'?'memory-stick':'hard-drive' }}"></i> {{ $label }}</small><progress max="{{ max(1,$node->$field) }}" value="{{ $used }}"></progress><span>{{ round($used/1024,1) }} / {{ round($node->$field/1024,1) }} GiB</span></div>
@endforeach
<div class="cpu"><small><i class="ui-icon i-cpu"></i> CPU</small>{{ $node->servers_sum_cpu??0 }}%<small>{{ $node->servers_count }} servers</small></div>
</div>
