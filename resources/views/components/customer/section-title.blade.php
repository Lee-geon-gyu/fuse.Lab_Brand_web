{{-- 마이페이지·계정 설정 구역 제목: Geist 40 + Playfair 이탤릭 부제 (Figma Updates · Files · Estimate · Contact · Account) --}}
@props(['title', 'tagline' => null])
<h2 {{ $attributes->class(['flex flex-wrap items-baseline gap-x-4 pb-7 leading-[1.2]']) }}>
    <span class="font-display text-[32px] font-semibold tracking-[-1.2px] text-white xl:text-[40px]">{{ $title }}</span>
    @if ($tagline)
        <span class="font-serif text-lg text-sub italic xl:text-[22px]">{{ $tagline }}</span>
    @endif
</h2>
