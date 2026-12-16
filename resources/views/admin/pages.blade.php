@if($paginator->hasPages())
<nav class="paging" aria-label="Pagination">
<span>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
@foreach($elements as $element)
    @if(is_string($element))<span>{{ $element }}</span>
    @else
        @foreach($element as $number=>$href)
            <a href="{{ $href }}" @if($number===$paginator->currentPage()) aria-current="page" @endif>{{ $number }}</a>
        @endforeach
    @endif
@endforeach
</nav>
@endif
