<div data-monitor data-services="{{ !$checks || collect($checks)->contains('state','stale') ? 'missing' : 'ready' }}" class="health-summary">
    <div><i class="ui-icon i-triangle-alert {{ $issues ? 'warning' : 'healthy' }}"></i><strong>{{ $issues }}</strong><span>Service alerts</span></div>
    <div><i class="ui-icon i-activity"></i><strong>{{ count($checks) }}</strong><span>Service checks</span></div>
    <div><i class="ui-icon i-heart-pulse"></i><strong data-responding>{{ collect($samples)->where('state','online')->count() }} / {{ $nodes->count() }}</strong><span>Responding nodes</span></div>
    <div><i class="ui-icon i-clock"></i><strong data-stale>{{ collect($samples)->where('state','stale')->count() }}</strong><span>Stale readings</span></div>
</div>
@if(collect($checks)->contains(fn($c)=>$c['name']==='Laravel scheduler' && $c['state']!=='healthy'))
<p class="notice warning">Scheduler heartbeat missing or late. Check the one-minute schedule:run task and confirm PHP, the scheduler and the queue use the same persistent cache. Direct checks still work here.</p>
@endif
<div class="service-board"><section class="report">
<header><h2>Panel services</h2><small>Every minute</small></header>
@forelse(collect($checks)->sortBy(fn($c)=>['critical'=>0,'warning'=>1,'stale'=>2,'unavailable'=>3,'healthy'=>4][$c['state']]) as $i=>$check)
<details class="health-line" id="service-{{ $i }}">
<summary><b>{{ $check['name'] }}</b><span class="signal {{ $check['state'] }}">{{ ucfirst($check['state']) }}</span><span>{{ $check['detail'] }}</span><time>{{ date('M j H:i:s',strtotime($check['at'])) }}</time></summary>
<p>{{ $check['ms'] }} ms &middot; {{ $check['hint'] }}</p></details>
@empty
<p>Waiting for the first service check.</p>
@endforelse
</section>
<section class="report">
<header><h2>Wings</h2><small>Every two minutes &middot; stale after five</small></header>
@forelse($nodes as $node)
@php($sample=$samples[$node->id])
@include('admin.node-reading')
@empty<p>No nodes yet. <a href="/admin/nodes/new">Connect Wings</a></p>@endforelse
</section>
</div>
