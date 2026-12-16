@php
$status=($directory??false) && $node->maintenance_mode ? 'maintenance' : $sample['state'];
$degraded=$status==='online'&&!empty($sample['warning']);
$tone=$degraded?'warning':$status;
$heart=match ($tone) {
    'online','warning','stale','maintenance'=>'heart-pulse',
    'offline','unreachable','timeout','DNS failure','TLS failure','connection error','authentication failed','access denied'=>'heart-crack',
    default=>'heart',
};
@endphp
<span class="node-status" data-node-status="{{ $node->id }}" data-state="{{ $status }}" title="{{ $sample['warning']??ucfirst($status) }}">
    <i aria-hidden="true" class="ui-icon i-{{ $heart }} {{ in_array($tone,['online','warning','stale','maintenance'])?$tone:'' }}"></i>
    <span>{{ $degraded?'Degraded':ucfirst($status) }}</span>
</span>
