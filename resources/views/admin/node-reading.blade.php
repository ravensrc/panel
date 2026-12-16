<article data-version="{{ $sample['version']??'Unknown' }}" data-system="{{ $sample['os']??'Unknown' }} &middot; {{ $sample['arch']??'Unknown' }}" data-threads="{{ $sample['threads']??'Unknown' }}" id="node-{{ $node->id }}">
@include('admin.capacity')
@if(!empty($sample['warning']))<p role="alert">{{ $sample['warning'] }}</p>@endif
@if($sample['state']==='pending')<p>No scheduled reading yet. Run checks to contact Wings directly.</p>@endif
@if($node->servers_count===0)
<p>No servers assigned. Server usage is unavailable. @if(isset($sample['latency'])) Wings latency {{ $sample['latency'] }} ms. @endif</p>
@else
<div class="node-sample">
@foreach(['cpu_absolute'=>'CPU','memory_bytes'=>'Memory','disk_bytes'=>'Disk'] as $key=>$label)
<div><small>Servers &middot; {{ $label }}</small>{{ isset($sample[$key])?($key==='cpu_absolute'?round($sample[$key],1).'%':round($sample[$key]/1073741824,2).' GiB'):'Unavailable' }}</div>
@endforeach
<div><small>Running</small>{{ isset($sample['states'])?count(array_filter($sample['states'],fn($s)=>$s==='running')):'Unknown' }}</div>
<div><small>Latency</small>{{ isset($sample['latency'])?$sample['latency'].' ms':'Unavailable' }}</div>
</div>
@endif
<details id="diagnostic-{{ $node->id }}"><summary>Wings {{ $sample['version']??'version unavailable' }} &middot; System details</summary>
<div class="pair">Update check <span>{{ $sample['release']['state'] }}</span></div>
<div class="pair">Same major / stable <a href="{{ $sample['release']['notes'] }}">{{ $sample['release']['latest']??'Unknown' }} / {{ $sample['release']['stable']??'Unknown' }}</a></div>
<div class="pair">System <span>{{ $sample['os']??'Unknown' }} &middot; {{ $sample['arch']??'Unknown' }}</span></div>
<div class="pair">Hardware <span>{{ $sample['threads']??'Unknown' }} threads &middot; {{ isset($sample['ram'])?round($sample['ram']/1073741824,1).' GiB':'Memory unknown' }}</span></div>
@if($node->servers_count)<p>Usage totals cover server processes and tracked disk. CPU uses 100% per logical processor.</p>@endif
</details>
<p class="caption">Checked {{ isset($sample['at'])?date('M j H:i:s T',$sample['at']):'never' }} &middot; Last contact {{ isset($sample['last'])?date('M j H:i:s T',$sample['last']):'unknown' }}</p>
</article>
