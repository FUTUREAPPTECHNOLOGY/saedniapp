@if ($paginator->hasPages())
    <nav style="display:flex;align-items:center;justify-content:space-between;gap:1rem;">
        <div></div>
        <div style="display:flex;align-items:center;gap:.375rem;">
            @if ($paginator->onFirstPage())
                <span class="pg-btn pg-disabled">&lsaquo; السابق</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="pg-btn">&lsaquo; السابق</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="pg-btn">التالي &rsaquo;</a>
            @else
                <span class="pg-btn pg-disabled">التالي &rsaquo;</span>
            @endif
        </div>
    </nav>
@endif
