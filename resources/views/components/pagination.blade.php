{{-- 페이지 번호 (관리자 견적문의 목록의 ‹ 01 02 03 › 형식). AppServiceProvider 에서 기본 뷰로 지정 --}}
@if ($paginator->hasPages())
    <nav class="flex items-center justify-center gap-5 font-mono text-xs text-muted" aria-label="페이지">
        @if ($paginator->onFirstPage())
            <span aria-hidden="true">‹</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="이전" class="hover:text-white">‹</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span>{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="text-white underline underline-offset-4">{{ str_pad($page, 2, '0', STR_PAD_LEFT) }}</span>
                    @else
                        <a href="{{ $url }}" class="hover:text-white">{{ str_pad($page, 2, '0', STR_PAD_LEFT) }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="다음" class="hover:text-white">›</a>
        @else
            <span aria-hidden="true">›</span>
        @endif
    </nav>
@endif
