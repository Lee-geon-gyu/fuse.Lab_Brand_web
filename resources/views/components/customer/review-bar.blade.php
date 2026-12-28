{{--
    확인 화면 상단 바 (Figma Customer/ReviewBar, 높이 72px)
    - 왼쪽: ← 프로젝트로 · 프로젝트명 · STEP 0N · 단계 이름. 가운데($center): 탭. 오른쪽($right): 버전 선택 · 비교 링크 등
    - 좁은 화면에서는 왼쪽 줄 아래로 가운데·오른쪽이 내려감
--}}
@props(['project', 'step', 'stepName', 'backUrl' => null])
<header class="flex shrink-0 flex-wrap items-center justify-between gap-x-8 gap-y-3 border-b border-line bg-black px-4 py-3 lg:h-[72px] lg:flex-nowrap lg:px-10 lg:py-0">
    <div class="flex min-w-0 items-center gap-3 sm:gap-4">
        <a href="{{ $backUrl ?? route('customer.home') }}" class="text-sm tracking-[-0.28px] whitespace-nowrap text-sub transition hover:text-white">← 프로젝트로</a>
        <span class="h-4 w-px shrink-0 bg-line" aria-hidden="true"></span>
        <p class="min-w-0 truncate text-[15px] font-medium tracking-[-0.3px]" title="{{ $project }}">{{ $project }}</p>
        <span class="shrink-0 font-mono text-[13px] font-medium tracking-[0.26px] whitespace-nowrap text-accent">{{ $step }}</span>
        <span class="truncate text-sm tracking-[-0.28px] whitespace-nowrap text-sub max-sm:hidden">{{ $stepName }}</span>
    </div>
    @isset($center)
        <nav class="flex min-w-0 items-center gap-8 overflow-x-auto text-[15px] font-medium tracking-[-0.3px] whitespace-nowrap max-lg:order-3 max-lg:w-full">
            {{ $center }}
        </nav>
    @endisset
    @isset($right)
        <div class="flex shrink-0 items-center gap-5 max-lg:ml-auto">
            {{ $right }}
        </div>
    @endisset
</header>
