{{-- Guideline (333:15143): 작업 원칙 카드 5장 --}}
@php
    $bars = [2, 3, 1, 2, 3, 2, 1, 2, 4, 2, 3, 1, 2, 2, 1, 1, 2, 2, 4, 4, 2, 2, 3, 3, 1, 1];
@endphp
<section id="why-us" class="guide" aria-labelledby="guide-title">
    <div class="guide__head" data-reveal>
        <div>
            <h2 id="guide-title" class="home-title">{{ slot('home.guide.title', 'Guideline') }}</h2>
            <p class="home-sub mt-[18px]">{{ slot('home.guide.sub', 'Follow during executions.') }}</p>
        </div>
        <div class="tech__bars max-md:hidden" aria-hidden="true">
            @foreach ($bars as $width)
                <i style="--w: {{ $width }}px"></i>
            @endforeach
        </div>
    </div>

    <ul class="guide__list">
        @foreach ([
            ['accent' => slot('home.guide.1.accent', '투명한'), 'title' => slot('home.guide.1.title', '제작 과정'), 'desc' => slot('home.guide.1.desc', '마이페이지에서 페이지별·기능별 진행 상황을 직접 확인할 수 있습니다.', 'multiline')],
            ['accent' => slot('home.guide.2.accent', '유연한'), 'title' => slot('home.guide.2.title', '인력 배치'), 'desc' => slot('home.guide.2.desc', "팀원 간 프로젝트 정보를 공유하고,\n상황에 따라 유연하게 업무를 지원합니다.", 'multiline')],
            ['accent' => slot('home.guide.3.accent', '불필요한'), 'title' => slot('home.guide.3.title', '절차 최소화'), 'desc' => slot('home.guide.3.desc', '담당자 부재나 내부 승인·전달 과정에서 발생하는 지연을 최소화합니다.', 'multiline')],
            ['accent' => slot('home.guide.4.accent', '기획부터'), 'title' => slot('home.guide.4.title', '개발까지 한 팀'), 'desc' => slot('home.guide.4.desc', "기획부터 디자인·퍼블리싱·개발까지 하나의\n팀에서 직접 수행합니다.", 'multiline')],
            ['accent' => slot('home.guide.5.accent', 'AEO·GEO'), 'title' => slot('home.guide.5.title', '최적화'), 'desc' => slot('home.guide.5.desc', '검색엔진과 AI 검색 환경을 고려해 웹사이트의 콘텐츠와 구조를 설계합니다.', 'multiline')],
        ] as $item)
            <li class="guide__card" data-reveal data-reveal-delay="{{ $loop->index * 0.08 }}">
                <span class="guide__no">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <div>
                    <h3 class="guide__title"><b>{{ $item['accent'] }}</b> {{ $item['title'] }}</h3>
                    <p class="guide__desc">{{ $item['desc'] }}</p>
                </div>
            </li>
        @endforeach
    </ul>
</section>
