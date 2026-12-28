{{-- 견적문의 (Figma Admin — 견적문의 333:16965): 상태 탭 · 검색 · 목록 + 오른쪽 상세 패널 --}}
@extends('layouts.admin')

@section('title', 'Inquiries')

@php
    $tabs = [['label' => '전체', 'status' => null, 'count' => $total]];
    foreach (\App\Enums\InquiryStatus::cases() as $case) {
        $tabs[] = ['label' => $case->label(), 'status' => $case, 'count' => (int) ($counts[$case->value] ?? 0)];
    }
    $keep = fn (array $extra = []) => array_filter($extra + \Illuminate\Support\Arr::only($filters, ['status', 'q']));
@endphp

@section('content')
    <div class="flex flex-col gap-8 lg:gap-10">
        <x-admin.page-header crumb="ADMIN / 02" title="Inquiries" tagline="Every request, tracked."
            :description="'홈페이지 견적문의 폼으로 들어온 요청 · 총 '.number_format($total).'건'" />

        <div class="flex flex-col gap-6 xl:flex-row xl:items-end xl:justify-between">
            <nav class="flex flex-wrap gap-x-7 gap-y-3" aria-label="상태별 보기">
                @foreach ($tabs as $tab)
                    <x-admin.tab :href="route('admin.inquiries.index', array_filter(['status' => $tab['status']?->value, 'q' => $term]))" :active="($activeStatus === $tab['status'])">{{ $tab['label'] }} {{ $tab['count'] }}</x-admin.tab>
                @endforeach
            </nav>
            <form method="get" action="{{ route('admin.inquiries.index') }}" role="search" class="flex flex-wrap items-center gap-4">
                @if ($activeStatus)
                    <input type="hidden" name="status" value="{{ $activeStatus->value }}">
                @endif
                <label class="flex w-full items-center gap-3 border-b border-line-strong py-2.5 text-muted focus-within:border-white sm:w-80">
                    <span class="text-[15px]" aria-hidden="true">⌕</span>
                    <input type="search" name="q" value="{{ $term }}" placeholder="이름 · 회사 · 문의 내용 검색" aria-label="검색어" maxlength="100"
                        class="min-w-0 flex-1 bg-transparent text-sm text-white placeholder:text-muted focus:outline-none">
                </label>
                <x-admin.button variant="outline">검색</x-admin.button>
                <a href="{{ route('admin.inquiries.index') }}" class="ac-btn ac-btn--outline">초기화</a>
            </form>
        </div>

        <div class="flex flex-col gap-10 xl:flex-row xl:items-start xl:gap-0">
            @php
                // 상세가 옆에 열리면 목록이 좁아지므로 넓은 화면에서만 나머지 칸을 보임
                $wideOnly = $selected ? 'xl:hidden min-[112.5rem]:block' : '';
                $phoneOnly = $selected ? 'min-[112.5rem]:block' : 'xl:block';
                $dateOnly = $selected ? 'xl:hidden min-[90rem]:block' : '';
            @endphp
            <div class="flex min-w-0 flex-1 flex-col gap-8 xl:pr-10">
                <div class="flex flex-col">
                    <div class="flex items-center gap-4 border-b border-line-strong px-3 pt-3.5 pb-3 text-xs whitespace-nowrap text-muted sm:gap-6">
                        <span class="w-8 shrink-0">no.</span>
                        <span class="w-16 shrink-0">이름</span>
                        <span class="hidden w-[110px] shrink-0 md:block {{ $wideOnly }}">회사</span>
                        <span class="hidden w-28 shrink-0 {{ $phoneOnly }}">연락처</span>
                        <span class="min-w-0 flex-1">문의 내용</span>
                        <span class="hidden w-12 shrink-0 sm:block {{ $dateOnly }}">접수일</span>
                        <span class="w-[84px] shrink-0">상태</span>
                    </div>
                    @forelse ($inquiries as $inquiry)
                        @php $active = $selected?->is($inquiry); @endphp
                        <a href="{{ route('admin.inquiries.show', ['inquiry' => $inquiry->id] + $keep(['page' => $inquiries->currentPage() > 1 ? $inquiries->currentPage() : null])) }}#inquiry-detail"
                            @if ($active) aria-current="true" @endif
                            @class(['flex items-center gap-4 px-3 py-[18px] whitespace-nowrap sm:gap-6', 'border-l-2 border-accent bg-surface-2' => $active, 'border-b border-line hover:bg-surface-2' => ! $active])>
                            <span class="w-8 shrink-0 truncate font-mono text-[13px] text-sub">{{ $inquiry->id }}</span>
                            <span class="w-16 shrink-0 truncate text-sm text-white" title="{{ $inquiry->name }}">{{ $inquiry->name }}</span>
                            <span class="hidden w-[110px] shrink-0 truncate text-sm text-white md:block {{ $wideOnly }}" title="{{ $inquiry->company }}">{{ $inquiry->company ?: '—' }}</span>
                            <span class="hidden w-28 shrink-0 truncate font-mono text-[13px] text-sub {{ $phoneOnly }}">{{ $inquiry->phone ?: '—' }}</span>
                            <span class="min-w-0 flex-1 truncate text-sm text-white" title="{{ $inquiry->message }}">{{ $inquiry->message }}</span>
                            <span class="hidden w-12 shrink-0 truncate font-mono text-[13px] text-sub sm:block {{ $dateOnly }}">{{ $inquiry->created_at->format('m.d') }}</span>
                            <span class="flex w-[84px] shrink-0 items-center"><x-admin.inquiry-status :status="$inquiry->status" /></span>
                        </a>
                    @empty
                        <p class="border-b border-line py-16 text-center text-sm text-muted">
                            {{ $term !== '' || $activeStatus ? '조건에 맞는 견적문의가 없습니다.' : '아직 접수된 견적문의가 없습니다.' }}
                        </p>
                    @endforelse
                </div>
                {{ $inquiries->links() }}
            </div>

            @if ($selected)
                <aside id="inquiry-detail" aria-label="견적문의 상세" class="flex w-full shrink-0 flex-col gap-7 border-line pt-2 xl:w-[420px] min-[112.5rem]:w-[520px] xl:border-l xl:pl-10">
                    <div class="flex items-center justify-between text-[13px]">
                        <p class="font-mono text-xs tracking-[1px] text-accent">NO. {{ $selected->id }}</p>
                        <a href="{{ route('admin.inquiries.index', $keep(['page' => $filters['page'] ?? null])) }}" class="ac-mini">닫기 ×</a>
                    </div>
                    <h2 class="text-[28px] font-medium tracking-[-0.5px] text-white">{{ $selected->name }} 님의 문의</h2>

                    <dl class="flex flex-col">
                        @php
                            $rows = [
                                '이메일' => $selected->email,
                                '연락처' => $selected->phone ?: '—',
                                '회사' => $selected->company ?: '—',
                                '예산' => $selected->budget ?: '—',
                                '일정' => $selected->schedule ?: '—',
                            ];
                            if ($selected->category) {
                                $rows['문의 유형'] = $selected->category;
                            }
                            $rows += [
                                '접수일' => $selected->created_at->format('Y.m.d H:i'),
                                '개인정보 동의' => $selected->privacy_agreed ? '동의함' : '동의 안 함',
                                '최종 수정' => $selected->handler ? $selected->updated_at->format('Y.m.d H:i').' · '.$selected->handler->name : '—',
                                '접수 IP' => $maskedIp,
                            ];
                        @endphp
                        @foreach ($rows as $label => $value)
                            <div class="flex items-start gap-4 border-b border-line py-[11px]">
                                <dt class="w-[104px] shrink-0 text-[13px] text-muted">{{ $label }}</dt>
                                <dd class="min-w-0 flex-1 truncate text-sm text-white" title="{{ $value }}">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div class="flex flex-col gap-2.5">
                        <p class="text-[13px] text-muted">프로젝트 내용</p>
                        <p class="text-sm leading-6 whitespace-pre-line text-white">{{ $selected->message }}</p>
                    </div>

                    <form method="post" id="inquiry-update" action="{{ route('admin.inquiries.update', ['inquiry' => $selected] + $filters) }}" class="flex flex-col gap-3 border-t border-line-strong pt-5" data-guard @if ($errors->hasAny(['status', 'admin_memo'])) data-dirty @endif>
                        @csrf
                        @method('PATCH')
                        <div class="flex items-center gap-4">
                            <label for="inquiry-status" class="text-[13px] text-muted">상태</label>
                            <x-admin.select name="status" id="inquiry-status">
                                @foreach (\App\Enums\InquiryStatus::cases() as $case)
                                    <option value="{{ $case->value }}" @selected(old('status', $selected->status->value) === $case->value) class="bg-black">{{ $case->label() }}</option>
                                @endforeach
                            </x-admin.select>
                        </div>
                        @error('status')
                            <p class="text-[13px] text-danger" role="alert">{{ $message }}</p>
                        @enderror
                        <label for="inquiry-memo" class="text-[13px] text-muted">관리자 메모</label>
                        <textarea id="inquiry-memo" name="admin_memo" rows="4" maxlength="5000"
                            class="h-28 w-full resize-y rounded-lg border border-line-strong bg-transparent px-4 py-3.5 text-sm leading-[22px] text-white focus:border-accent focus:outline-none">{{ old('admin_memo', $selected->admin_memo) }}</textarea>
                        @error('admin_memo')
                            <p class="text-[13px] text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </form>

                    <div class="flex items-center justify-between">
                        <x-admin.button form="inquiry-update">저장</x-admin.button>
                        <form method="post" action="{{ route('admin.inquiries.destroy', ['inquiry' => $selected] + $filters) }}" x-data @submit="if (! confirm('이 견적문의를 삭제할까요?')) $event.preventDefault()">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ac-btn ac-btn--danger">삭제</button>
                        </form>
                    </div>
                </aside>
            @endif
        </div>
    </div>
@endsection
