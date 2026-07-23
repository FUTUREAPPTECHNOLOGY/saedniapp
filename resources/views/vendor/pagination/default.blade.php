@if ($paginator->hasPages())
    <nav style="display:flex;align-items:center;justify-content:space-between;gap:1rem;">

        {{-- Info --}}
        <p style="font-size:.8125rem;color:var(--color-text-muted);margin:0;">
            عرض
            <span style="font-weight:600;color:var(--color-dark);">{{ $paginator->firstItem() }}</span>
            –
            <span style="font-weight:600;color:var(--color-dark);">{{ $paginator->lastItem() }}</span>
            من
            <span style="font-weight:600;color:var(--color-dark);">{{ $paginator->total() }}</span>
            نتيجة
        </p>

        {{-- Buttons --}}
        <div style="display:flex;align-items:center;gap:.375rem;">

            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <span class="pg-btn pg-disabled">&lsaquo;</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="pg-btn">&lsaquo;</a>
            @endif

            {{-- Page numbers --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span style="padding:.375rem .5rem;font-size:.8125rem;color:var(--color-text-muted);">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="pg-btn pg-active">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="pg-btn">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="pg-btn">&rsaquo;</a>
            @else
                <span class="pg-btn pg-disabled">&rsaquo;</span>
            @endif

        </div>
    </nav>
@endif
