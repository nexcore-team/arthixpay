@if ($list->hasPages())
    <nav class="app-pager" aria-label="Pages">
        <span>{{ $list->firstItem() }} to {{ $list->lastItem() }} of {{ $list->total() }}</span>
        @if ($list->previousPageUrl())
            <a class="app-button" href="{{ $list->previousPageUrl() }}" rel="prev">Previous</a>
        @endif
        @if ($list->nextPageUrl())
            <a class="app-button" href="{{ $list->nextPageUrl() }}" rel="next">Next</a>
        @endif
    </nav>
@endif
