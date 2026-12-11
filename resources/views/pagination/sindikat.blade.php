{{-- Pagination seragam Sindikat (default untuk semua ->links()). Gaya: .sd-pager & .pagination di public/css/sindikat.css --}}
@if ($paginator->hasPages())
<nav class="sd-pager" aria-label="Navigasi halaman">
    @if (method_exists($paginator, 'total'))
        <div class="sd-pager-info">Menampilkan <b>{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}</b> dari <b>{{ number_format($paginator->total(), 0, ',', '.') }}</b> data</div>
    @else
        <div class="sd-pager-info">Halaman <b>{{ $paginator->currentPage() }}</b></div>
    @endif
    <ul class="pagination">
        @if ($paginator->onFirstPage())
            <li class="page-item disabled" aria-disabled="true"><span class="page-link" aria-hidden="true"><i class="bi bi-chevron-left"></i></span></li>
        @else
            <li class="page-item"><a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></a></li>
        @endif

        @isset($elements)
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="page-item disabled sd-pg-gap" aria-disabled="true"><span class="page-link">…</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @php $jauh = abs($page - $paginator->currentPage()) > 1 && $page != 1 && $page != $paginator->lastPage(); @endphp
                        @if ($page == $paginator->currentPage())
                            <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                        @else
                            <li class="page-item {{ $jauh ? 'sd-pg-jauh' : '' }}"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach
        @endisset

        @if ($paginator->hasMorePages())
            <li class="page-item"><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></a></li>
        @else
            <li class="page-item disabled" aria-disabled="true"><span class="page-link" aria-hidden="true"><i class="bi bi-chevron-right"></i></span></li>
        @endif
    </ul>
</nav>
@endif
