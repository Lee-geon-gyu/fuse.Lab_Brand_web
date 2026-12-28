{{-- 하단 CTA (Your project could be next.). 문구는 부르는 화면이 slot() 으로 넘김: $lead, $trail, $italic, $button. 버튼은 메인 Contact 구간(#contact)으로 이동 --}}
<section class="pf-cta relative isolate flex min-h-[560px] items-center justify-center overflow-hidden px-5 py-24 lg:h-[900px] lg:items-start lg:py-0 lg:pt-[216.5px]" aria-label="프로젝트 문의">
    <div data-pf-cta-art class="absolute inset-0 -z-10" aria-hidden="true">
        <img src="{{ asset('images/portfolio/cta-dither.svg') }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover object-bottom">
    </div>
    <img src="{{ asset('images/portfolio/barcode.svg') }}" alt="" data-pf-cta-barcode aria-hidden="true" width="240" height="28"
        class="absolute top-[110px] right-5 hidden h-7 w-60 lg:right-15 lg:block">

    <div class="flex flex-col items-center gap-8 text-center lg:gap-0">
        {{-- 시안의 위쪽 1×40 빈 프레임 --}}
        <span class="hidden h-10 lg:block" aria-hidden="true"></span>
        <div class="font-display text-[clamp(42px,7.292vw,140px)] leading-none font-bold tracking-[-0.04em] whitespace-nowrap" data-pf-cta-title>
            <div data-pf-rise class="flex items-center justify-center gap-[0.23em]">
                <span data-pf-word>{{ $lead }}</span>
                {{-- 보라 마름모 + 흰 마름모(안에 보라 점) 겹침: Group 606 (213.9×142.6) --}}
                <span class="relative flex h-[1.018em] w-[1.528em] shrink-0" aria-hidden="true">
                    <span class="pf-diamond absolute top-0 left-0 text-[1.018em]"></span>
                    <span class="pf-diamond pf-diamond--core absolute top-0 left-[0.509em] text-[1.018em]" style="--pf-diamond-core: 0.36"></span>
                </span>
            </div>
            <div data-pf-rise class="mt-[0.06em] flex items-baseline justify-center gap-[0.23em] text-white/[0.22]">
                <span data-pf-word>{{ $trail }}</span>
                <span data-pf-word class="font-serif font-normal tracking-[-0.02em] italic">{{ $italic }}<span data-pf-dot class="text-[#5b18f1]">.</span></span>
            </div>
        </div>
        {{-- 시안의 아래쪽 1×56 빈 프레임 --}}
        <span class="hidden h-14 lg:block" aria-hidden="true"></span>

        <div data-pf-cta-action>
        <a href="{{ route('home') }}#contact"
            class="flex h-[60px] items-center justify-center gap-3 rounded-tl-3xl rounded-br-3xl bg-white pr-[34px] pl-10 font-kr text-lg leading-[normal] font-medium tracking-[-0.02em] text-black whitespace-nowrap transition hover:bg-white/85 lg:h-[70px] lg:w-[232px] lg:justify-start">
            {{ $button }}
            <img src="{{ asset('images/portfolio/icon-arrow-up-right-dark.svg') }}" alt="" width="24" height="24" class="size-6">
        </a>
        </div>
    </div>
</section>
