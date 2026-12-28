{{-- Service (333:14802): 목록에 올리면 오른쪽 상세가 바뀜 --}}
@php
    $services = [
        ['label' => slot_value('home.service.1.label', 'Electron·Tauri 기반 데스크톱 프로그램 제작'), 'title' => slot_value('home.service.1.title', "Electron·Tauri 기반\n데스크톱 프로그램 제작"), 'desc' => slot_value('home.service.1.desc', '웹 기술로 Windows·macOS에서 모두 동작하는 데스크톱 프로그램을 만듭니다.')],
        ['label' => slot_value('home.service.2.label', 'React 기반 웹서비스 및 MVP 개발'), 'title' => slot_value('home.service.2.title', "React 기반\n웹서비스 및 MVP 개발"), 'desc' => slot_value('home.service.2.desc', '아이디어를 빠르게 검증할 수 있는 최소 기능 제품부터 운영 서비스까지 개발합니다.')],
        ['label' => slot_value('home.service.3.label', '기업·브랜드 맞춤형 반응형 웹사이트 제작'), 'title' => slot_value('home.service.3.title', "기업·브랜드 맞춤형\n반응형 웹사이트 제작"), 'desc' => slot_value('home.service.3.desc', '브랜드의 이야기를 담아 모든 기기에서 자연스럽게 보이는 웹사이트를 제작합니다.')],
        ['label' => slot_value('home.service.4.label', '사용자 중심 웹·앱 UI/UX 디자인'), 'title' => slot_value('home.service.4.title', "사용자 중심\n웹·앱 UI/UX 디자인"), 'desc' => slot_value('home.service.4.desc', '사용 흐름을 먼저 설계하고 화면 구조와 시각 디자인까지 하나로 이어 줍니다.')],
        ['label' => slot_value('home.service.5.label', 'Three.js 기반 3D 인터랙티브 웹 제작'), 'title' => slot_value('home.service.5.title', "Three.js 기반\n3D 인터랙티브 웹 제작"), 'desc' => slot_value('home.service.5.desc', '공간을 탐색하고 반응하는 몰입형 3D 웹 경험을 구현합니다.')],
    ];
@endphp
<section id="services" class="service" x-data="serviceList({{ count($services) }})" @service-set="set($event.detail)" @service-fill="fill = $event.detail" aria-labelledby="service-title">
    <div class="service__inner">
        <div>
            <header>
                <h2 id="service-title" class="home-title">{{ slot('home.service.title', 'Service') }}</h2>
                <p class="home-sub mt-[5px]">{{ slot('home.service.sub', 'What we build.') }}</p>
            </header>

            <ul class="service__list">
                @foreach ($services as $service)
                    <li>
                        <button type="button" class="service__row" @mouseenter="set({{ $loop->index }})" @focus="set({{ $loop->index }})" @click="set({{ $loop->index }})"
                            :aria-current="active === {{ $loop->index }}" aria-current="{{ $loop->first ? 'true' : 'false' }}">
                            <span class="home-mono">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="service__label">{{ $service['label'] }}</span>
                            <img src="{{ asset('images/home/service-arrow.svg') }}" alt="" width="24" height="24" class="service__arrow">
                        </button>
                    </li>
                @endforeach
            </ul>

            <div class="service__count">
                <span class="home-bars home-bars--wide" :style="{ '--lit': lit() }" style="--lit: 20%; --bars: url('{{ asset('images/home/barcode-bars.svg') }}')" aria-hidden="true"></span>
                <span class="home-mono" x-text="label()" aria-live="polite">01 / {{ str_pad((string) count($services), 2, '0', STR_PAD_LEFT) }}</span>
            </div>
        </div>

        <div class="service__panel">
            <div class="service__visual">
                <img src="{{ asset('images/home/service-visual.webp') }}" alt="" width="780" height="497" loading="lazy">
            </div>
            <div class="service__texts">
                @foreach ($services as $service)
                    <div class="flex flex-col items-center gap-6" @unless ($loop->first) style="display: none" @endunless
                        x-show="active === {{ $loop->index }}" x-transition.opacity.duration.300ms>
                        <h3 class="service__title">{{ $service['title'] }}</h3>
                        <p class="service__desc">{{ $service['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
