{{-- 인증 화면 제목 (Geist 56 + Playfair 이탤릭 부제) + 안내 문구 --}}
@props(['title', 'tagline' => null, 'lead' => null, 'loose' => false])
<div>
    <h1 class="flex flex-wrap items-baseline gap-x-4 gap-y-1 leading-[1.3]">
        <span class="font-display text-[40px] font-semibold tracking-[-1.6px] text-white lg:text-[56px] lg:tracking-[-2.24px]">{{ $title }}</span>
        @if ($tagline)
            <span class="font-serif text-xl text-sub italic lg:text-2xl">{{ $tagline }}</span>
        @endif
    </h1>
    @if ($lead)
        <p @class(['pt-3 pb-11 text-base tracking-[-0.32px] text-sub', 'leading-[1.6]' => $loose, 'leading-[1.2]' => ! $loose])>{{ $lead }}</p>
    @endif
</div>
