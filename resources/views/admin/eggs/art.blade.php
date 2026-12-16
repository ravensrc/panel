@php($cover = $egg->coverUrl())
        @php($logo = $egg->logoUrl())
        <span class="egg-cover">
            @if($cover)<img class="egg-art" loading="lazy" src="{{ $cover }}" alt="">@endif
            <span class="egg-emblem">
                @if($logo)<img loading="lazy" src="{{ $logo }}" alt="">@else<i class="ui-icon i-boxes"></i>@endif
            </span>
        </span>
