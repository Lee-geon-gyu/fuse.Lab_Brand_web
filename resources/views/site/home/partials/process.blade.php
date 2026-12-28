{{-- Process (333:14718): 7단계 · 4번의 고객 확인. 홀수 단계는 왼쪽, 짝수 단계는 오른쪽으로 엇갈려 놓음 --}}
@php
    $steps = [
        ['title' => slot_value('home.process.1.title', '상담 및 견적 · 계약'), 'desc' => slot_value('home.process.1.desc', '요구사항을 확인하고 범위와 일정, 금액을 확정'), 'check' => null, 'lit' => 100, 'image' => 'process-step-01.webp', 'dim' => false],
        ['title' => slot_value('home.process.2.title', '기획서 및 기능명세 작성'), 'desc' => slot_value('home.process.2.desc', '사이트 구조와 기능 목록(기능명세)을 문서로 정리'), 'check' => slot_value('home.process.check1', '고객 확인'), 'lit' => 28, 'image' => 'process-step-02.webp', 'dim' => true],
        ['title' => slot_value('home.process.3.title', '와이어프레임 작성'), 'desc' => slot_value('home.process.3.desc', '색과 이미지를 뺀 화면 뼈대 설계도로, 배치와 흐름을 먼저 확정'), 'check' => slot_value('home.process.check2', '고객 컨펌'), 'lit' => 44, 'image' => 'process-step-03.webp', 'dim' => false],
        ['title' => slot_value('home.process.4.title', '디자인 시안 제작'), 'desc' => slot_value('home.process.4.desc', '확정된 와이어프레임 위에 색·타이포·이미지를 입힌 화면 시안'), 'check' => slot_value('home.process.check3', '고객 컨펌'), 'lit' => 58, 'image' => 'process-step-04.webp', 'dim' => false],
        ['title' => slot_value('home.process.5.title', '퍼블리싱 및 개발'), 'desc' => slot_value('home.process.5.desc', '시안을 반응형 화면으로 옮기고 기능과 관리자 화면을 구현'), 'check' => null, 'lit' => 72, 'image' => 'process-step-05.webp', 'dim' => false],
        ['title' => slot_value('home.process.6.title', '최종 검수 및 오픈'), 'desc' => slot_value('home.process.6.desc', '기기·브라우저별 점검을 마치고 고객 검수를 거쳐 서비스를 공개'), 'check' => slot_value('home.process.check4', '고객 검수'), 'lit' => 86, 'image' => 'process-step-06.webp', 'dim' => false],
        ['title' => slot_value('home.process.7.title', '유지보수'), 'desc' => slot_value('home.process.7.desc', '오픈 이후 수정 요청과 점검을 마이페이지에서 이어서 관리'), 'check' => null, 'lit' => 100, 'image' => 'process-step-07.webp', 'dim' => false],
    ];
@endphp
<section id="process" class="process" aria-labelledby="process-title">
    <header class="process__head">
        <h2 id="process-title" class="home-title">{{ slot('home.process.title', 'Process') }}</h2>
        <p class="home-sub">{{ slot('home.process.sub', 'Seven steps, four checkpoints.') }}</p>
    </header>

    <div class="process__body">
        <div class="process__art-rail" aria-hidden="true">
            <div class="process__art">
                <img src="{{ asset('images/home/process-in-the.svg') }}" alt="" class="process__art-in" loading="lazy">
                <img src="{{ asset('images/home/process-making.svg') }}" alt="" class="process__art-making" loading="lazy">
            </div>
        </div>

        <ol class="process__list">
            @foreach ($steps as $step)
                <li class="step {{ $loop->first ? 'step--lead' : '' }}">
                    <div class="step__media">
                        @if ($step['image'])
                            <img src="{{ asset('images/home/'.$step['image']) }}" alt="" loading="lazy" style="opacity: {{ $step['dim'] ? 0.5 : 0.9 }}">
                        @endif
                        @unless ($loop->first)
                            <span class="step__label home-mono">IMAGE — STEP {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        @endunless
                    </div>
                    <div class="step__body">
                        <div class="step__meta">
                            <span class="home-mono">STEP {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="home-bars home-bars--fine" style="--lit: {{ $step['lit'] }}%; --bars: url('{{ asset('images/home/process-bars.svg') }}')" aria-hidden="true"></span>
                            @if ($step['check'])
                                <span class="step__check">● {{ $step['check'] }}</span>
                            @endif
                        </div>
                        <h3 class="step__title">{{ $step['title'] }}</h3>
                        <p class="step__desc">{{ $step['desc'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>
