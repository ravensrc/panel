@php
$serverIds=collect($events instanceof \Illuminate\Contracts\Pagination\Paginator ? $events->items() : $events)->flatMap(fn($item)=>$item->subjects->where('subject_type','server')->pluck('subject_id'));
$serverNames=\ravensrc\Models\Server::whereIn('id',$serverIds)->pluck('name','id');
@endphp
<div class="events">
@forelse ($events as $event)
@php
    $parts=explode(':',$event->event,2);
    $group=['auth'=>'Security','server'=>'Server','user'=>'Account','admin'=>'Admin'][$parts[0]]??'System';
    $icon=['Security'=>'lock','Server'=>'server','Account'=>'users','Admin'=>'settings'][$group]??'activity';
    $icon=match(true){
        str_contains($event->event,'delete')=>'trash',
        str_contains($event->event,'login')=>'log-in',
        str_contains($event->event,'password')=>'key-round',
        str_contains($event->event,'update')=>'pencil',
        str_contains($event->event,'command')=>'terminal',
        str_contains($event->event,'create')=>'plus',
        default=>$icon,
    };
    $label=\ravensrc\Services\ActivitySummary::describe($event);
@endphp
<article data-group="{{ $group }}"><i class="ui-icon i-{{ $icon }}"></i><div><strong>{{ $label }}</strong><small>{{ $group }} &middot; {{ $event->actor instanceof \ravensrc\Models\User ? $event->actor->username : ($event->actor_id ? 'Actor #'.$event->actor_id : 'System or guest') }} &middot; {{ $event->ip ?: 'No source IP' }}</small>
@foreach($event->subjects as $subject)
@if($subject->subject_type==='server')<a href="/admin/servers/view/{{ $subject->subject_id }}">{{ $serverNames[$subject->subject_id]??'Server #'.$subject->subject_id }}</a>
@elseif($subject->subject_type==='user')<a href="/admin/users/view/{{ $subject->subject_id }}">User #{{ $subject->subject_id }}</a>
@else<span>{{ ucfirst(str_replace('_',' ',$subject->subject_type)) }} #{{ $subject->subject_id }}</span>@endif
@endforeach
</div><time datetime="{{ $event->timestamp->toIso8601String() }}">{{ $event->timestamp->format('M j, Y H:i:s') }}</time></article>

@empty<p>There are no events in this selection.</p>@endforelse
</div>
