@if($list->hasPages())
    <nav class="pagination" aria-label="Halaman {{ $label }}">
        <span>{{ $list->firstItem() ?? 0 }}–{{ $list->lastItem() ?? 0 }} dari {{ $list->total() }}</span>
        <div class="row-actions">
            @if($list->previousPageUrl())
                <a class="action" href="{{ $list->previousPageUrl() }}" rel="prev">Sebelumnya</a>
            @endif
            @if($list->nextPageUrl())
                <a class="action" href="{{ $list->nextPageUrl() }}" rel="next">Berikutnya</a>
            @endif
        </div>
    </nav>
@endif
