@extends('layouts.admin')
@section('title','Operations')
@section('content-header')
<h1>Operations</h1>
<div class="tools"><a href="{{ route('admin.activity') }}">Event history</a><a class="action primary" href="/admin/servers/new">Create server</a></div>
@endsection
@section('content')
<section class="report">
<header><h2><i class="ui-icon i-server"></i> Fleet</h2><a href="/admin/servers">{{ $counts['servers'] }} servers &rarr;</a></header>
<div class="fleet">
@foreach(['Running'=>$power['running']??0,'Stopped'=>$power['offline']??0,'Suspended'=>$statuses['suspended']??0,'Installing'=>$statuses['installing']??0,'Failed'=>($statuses['install_failed']??0)+($statuses['reinstall_failed']??0)] as $label=>$count)
<div data-state="{{ $label }}">
<i aria-hidden="true" class="ui-icon i-{{ ['Running'=>'circle-play','Stopped'=>'circle-stop','Suspended'=>'circle-pause','Installing'=>'arrow-down-to-line','Failed'=>'triangle-alert'][$label] }}"></i>
<span>{{ $label }}</span><strong>{{ $count }}</strong></div>
@endforeach
</div><p class="caption">Power states observed for {{ array_sum($power) }} servers. Lifecycle counts come from the panel and can overlap.</p>
</section>
<div class="overview"><div>
<section class="report"><header><h2><i class="ui-icon i-network"></i> Capacity by node</h2><a href="/admin/nodes">{{ $counts['nodes'] }} nodes &rarr;</a></header>
@forelse($nodes->take(8) as $node)
@include('admin.capacity',['sample'=>$samples[$node->id]])
@empty
<p>Connect Wings to start collecting usage. <a href="/admin/nodes/new">Add node &rarr;</a></p>
@endforelse
</section>
<section class="report"><header><h2><i class="ui-icon i-history"></i> Latest events</h2><a href="/admin/activity">Inspect all &rarr;</a></header>
@include('admin.timeline')
</section>
</div>
<aside>
<section class="report"><header><h2><i class="ui-icon i-heart-pulse"></i> System health</h2><a href="/admin/health">Diagnostics &rarr;</a></header>
<strong class="readout" data-online="{{ collect($samples)->where('state','online')->count() }}">{{ collect($samples)->where('state','online')->count() }} / {{ $nodes->count() }} nodes online</strong>
<p>{{ !$checks?'Waiting for scheduler':$issues.' checks need attention' }}</p>
@foreach($checks as $check)
@if($check['state']!=='healthy')<div class="pair"><span><i class="ui-icon i-circle-alert warning"></i> {{ $check['name'] }}</span><span class="signal {{ $check['state'] }}">{{ ucfirst($check['state']) }}</span></div>@endif
@endforeach
</section>
<section class="report"><header><h2><i class="ui-icon i-git-branch"></i> Panel release</h2><span class="signal">{{ $release['channel'] }}</span></header>
<h3>{{ $release['installed'] }}</h3>
<p>{{ $release['state'] }}</p>
<div class="pair">Same major <b>{{ $release['latest']??'Unknown' }}</b></div>
<div class="pair">Latest stable <b>{{ $release['stable']??'Unknown' }}</b></div>
<p class="caption">Last successful check<br>{{ $release['at']?date('M j, Y H:i T',$release['at']):'No result recorded' }}</p>
<a href="{{ $release['notes'] }}">Release notes &rarr;</a>
</section>
<section class="report"><header><h2><i class="ui-icon i-layout-grid"></i> Workspace</h2></header>
@foreach(['users'=>'Registered users','eggs'=>'Eggs'] as $id=>$label)
<a class="pair" href="/admin/{{ $id }}"><span><i class="ui-icon i-{{ $id==='users'?'users':'boxes' }}"></i> {{ $label }}</span> <b>{{ $counts[$id] }} &rarr;</b></a>
@endforeach
<div class="tools"><a href="/admin/users/new">Add user</a><a href="/admin/eggs/new">Create egg</a><a href="/admin/nodes/new">Add node</a></div>
</section>
<div class="tools"><a href="https://docs.ravensrc.net">Docs</a><a href="https://github.com/RavenSRC/Panel">GitHub</a><a href="{{ $version->getDiscord() }}">Discord</a><a href="{{ $version->getDonations() }}">Donate</a></div>
</aside>
</div>
@endsection
