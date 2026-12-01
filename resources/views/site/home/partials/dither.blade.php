{{-- 디더링 섹션 (333:15201): fuse.lab 글자 격자. 칸의 순서는 시안 그대로 --}}
@php
    $cells = explode(' ', 'u f motif-1 s e l motif-2 a b dot  motif-2 a f l u motif-1 s dot b e  motif-1 b u dot s e l a motif-2 f  dot e a f u motif-2 s motif-1 l b  e l motif-2 b f u motif-1 s dot a');
    $cells = array_values(array_filter($cells));
@endphp
<section class="dither" aria-label="fuse.lab">
    <div class="dither__grid" aria-hidden="true">
        @foreach ($cells as $glyph)
            <div class="dither__cell">
                <img src="{{ asset('images/home/dither-'.$glyph.'.svg') }}" alt="" class="g-{{ $glyph }}" loading="lazy" data-reveal data-reveal-delay="{{ (($loop->index % 10) + intdiv($loop->index, 10)) * 0.06 }}">
            </div>
        @endforeach
    </div>
    <div class="dither__fade dither__fade--top" aria-hidden="true"></div>
    <div class="dither__fade dither__fade--bottom" aria-hidden="true"></div>
</section>
