{{-- 사이트 공통 푸터 (Figma footer) --}}
<footer class="relative overflow-hidden bg-black px-5 pt-20 pb-24 lg:px-30 lg:py-30">
    <div class="flex flex-col items-center gap-12 lg:flex-row lg:items-center lg:gap-0">
        <address class="order-2 flex flex-1 flex-col items-center gap-4 text-base not-italic lg:order-none lg:items-start lg:text-lg lg:leading-[21px]">
            <a href="mailto:{{ slot_value('footer.email', 'hello@fuselab.example') }}">{{ slot('footer.email', 'hello@fuselab.example') }}</a>
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', slot_value('footer.phone', '02-0000-2026')) }}">{{ slot('footer.phone', '02-0000-2026') }}</a>
            <p>{{ slot('footer.address', '서울특별시 성동구 성수이로 00길 00, 4F') }}</p>
        </address>

        <div class="order-1 flex flex-1 flex-col items-center gap-4 lg:order-none">
            <img src="{{ asset('images/brand/logo-footer.svg') }}" alt="fuse.lab" width="514" height="106"
                class="h-auto w-[280px] sm:w-[400px] xl:w-[513.513px]">
            <p class="font-serif text-xl italic lg:text-2xl">{{ slot('footer.tagline', 'Ideas into working products.') }}</p>
        </div>

        <div class="order-3 flex flex-1 items-stretch justify-center gap-16 lg:justify-end lg:gap-[195px]">
            <ul class="flex flex-col justify-between gap-4 text-base lg:gap-[18.52px] lg:text-lg lg:leading-[21px]">
                <li><a href="{{ route('home') }}">home</a></li>
                <li><a href="{{ route('portfolio.index') }}">portfolio</a></li>
                <li><a href="{{ route('home') }}#services">Services</a></li>
                <li><a href="{{ route('home') }}#why-us">Why Us</a></li>
                <li><a href="{{ route('home') }}#contact">Contact</a></li>
            </ul>
            {{-- 주소는 관리자 문구(slot)로 입력. 비어 있으면 눌러도 갈 곳이 없으므로 링크 대신 흐린 아이콘만 둠 --}}
            @php
                $sns = [
                    ['url' => slot_value('footer.instagram', ''), 'label' => 'Instagram', 'icon' => 'sns-instagram', 'box' => 'relative block size-[50px]', 'w' => 29, 'h' => 29, 'img' => 'absolute inset-[20.92%]'],
                    ['url' => slot_value('footer.youtube', ''), 'label' => 'YouTube', 'icon' => 'sns-youtube', 'box' => 'relative block size-[50px]', 'w' => 29, 'h' => 20, 'img' => 'absolute inset-[30.27%_21.66%_28.77%_20.18%]'],
                    ['url' => slot_value('footer.kakaotalk', ''), 'label' => '카카오톡', 'icon' => 'sns-kakaotalk', 'box' => 'block size-[50px]', 'w' => 50, 'h' => 50, 'img' => ''],
                    ['url' => slot_value('footer.github', ''), 'label' => 'GitHub', 'icon' => 'sns-github', 'box' => 'block size-[29.08px]', 'w' => 29, 'h' => 29, 'img' => ''],
                ];
            @endphp
            <ul class="flex flex-col items-center justify-between">
                @foreach ($sns as $item)
                    @php $url = trim($item['url']); @endphp
                    <li>
                        @if ($url !== '' && $url !== '#')
                            <a href="{{ $url }}" class="{{ $item['box'] }}" aria-label="{{ $item['label'] }}" target="_blank" rel="noopener"><img src="{{ asset('images/ui/'.$item['icon'].'.svg') }}" alt="" width="{{ $item['w'] }}" height="{{ $item['h'] }}" class="{{ $item['img'] }}"></a>
                        @else
                            {{-- 링크가 아직 없어도 시안처럼 흰색으로 둠 (누를 수만 없음) --}}
                            <span class="{{ $item['box'] }}" role="img" aria-label="{{ $item['label'] }} (준비 중)"><img src="{{ asset('images/ui/'.$item['icon'].'.svg') }}" alt="" width="{{ $item['w'] }}" height="{{ $item['h'] }}" class="{{ $item['img'] }}"></span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    <p class="absolute bottom-8 left-1/2 -translate-x-1/2 text-sm whitespace-nowrap text-soft lg:top-[calc(50%+156px)] lg:bottom-auto lg:leading-[normal]">copyright@2026. fuselab agency</p>
    <nav class="absolute bottom-2.5 left-1/2 flex -translate-x-1/2 gap-4 text-xs whitespace-nowrap text-sub lg:top-[calc(50%+182px)] lg:bottom-auto" aria-label="약관">
        <a href="{{ route('terms') }}" class="hover:text-white">{{ slot('footer.terms', '이용약관') }}</a>
        <a href="{{ route('privacy') }}" class="hover:text-white">{{ slot('footer.privacy', '개인정보 수집·이용') }}</a>
    </nav>
</footer>
