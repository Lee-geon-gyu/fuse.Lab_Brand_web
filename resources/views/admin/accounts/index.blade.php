{{-- 관리자 계정 승인 (시안 없음: 견적문의 목록 표 스타일 재사용) --}}
@extends('layouts.admin')

@section('title', 'Accounts')

@php
    $tabs = [['label' => '전체', 'status' => null, 'count' => $total]];
    foreach (\App\Enums\UserStatus::cases() as $case) {
        $tabs[] = ['label' => $case->label(), 'status' => $case, 'count' => (int) ($counts[$case->value] ?? 0)];
    }
@endphp

@section('content')
    <div class="flex flex-col gap-8 lg:gap-10">
        <x-admin.page-header crumb="ADMIN / 08" title="Accounts" tagline="Who can sign in."
            :description="'관리자 계정 승인·정지 · 총 '.number_format($total).'명 · 승인 대기 '.number_format((int) ($counts['pending'] ?? 0)).'명'" />

        <nav class="flex flex-wrap gap-x-7 gap-y-3" aria-label="상태별 보기">
            @foreach ($tabs as $tab)
                <x-admin.tab :href="route('admin.accounts.index', array_filter(['status' => $tab['status']?->value]))" :active="$activeStatus === $tab['status']">{{ $tab['label'] }} {{ $tab['count'] }}</x-admin.tab>
            @endforeach
        </nav>

        <div class="flex flex-col gap-8">
            <div class="flex flex-col">
                <div class="flex items-center gap-4 border-b border-line-strong px-3 pt-3.5 pb-3 text-xs whitespace-nowrap text-muted sm:gap-6">
                    <span class="w-8 shrink-0">no.</span>
                    <span class="min-w-0 flex-1 sm:w-24 sm:flex-none">이름</span>
                    <span class="hidden min-w-0 flex-1 sm:block">이메일</span>
                    <span class="hidden w-20 shrink-0 md:block">가입일</span>
                    <span class="hidden w-28 shrink-0 lg:block">최근 로그인</span>
                    <span class="w-[84px] shrink-0">상태</span>
                    <span class="shrink-0 text-right max-sm:min-w-20 sm:w-24">처리</span>
                </div>
                @forelse ($accounts as $account)
                    @php $me = $account->is(auth()->user()); @endphp
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-line px-3 py-[18px] whitespace-nowrap sm:flex-nowrap sm:gap-6">
                        <span class="w-8 shrink-0 truncate font-mono text-[13px] text-sub">{{ $account->id }}</span>
                        <span class="min-w-0 flex-1 truncate text-sm text-white sm:w-24 sm:flex-none" title="{{ $account->name }}">{{ $account->name }}@if ($me) <span class="text-muted">(나)</span>@endif</span>
                        <span class="min-w-0 truncate font-mono text-[13px] text-sub max-sm:order-last max-sm:basis-full max-sm:pl-12 sm:flex-1" title="{{ $account->email }}">{{ $account->email }}</span>
                        <span class="hidden w-20 shrink-0 font-mono text-[13px] text-sub md:block">{{ $account->created_at->format('Y.m.d') }}</span>
                        <span class="hidden w-28 shrink-0 font-mono text-[13px] text-sub lg:block">{{ $account->last_login_at?->format('m.d H:i') ?? '—' }}</span>
                        <span class="flex w-[84px] shrink-0 items-center">
                            <x-admin.status :tone="match ($account->status) {
                                \App\Enums\UserStatus::Pending => 'accent',
                                \App\Enums\UserStatus::Active => 'white',
                                \App\Enums\UserStatus::Suspended => 'danger',
                            }">{{ $account->status->label() }}</x-admin.status>
                        </span>
                        <span class="flex shrink-0 items-center justify-end gap-3 text-[13px] max-sm:min-w-20 sm:w-24">
                            @if ($account->status !== \App\Enums\UserStatus::Active)
                                <form method="post" action="{{ route('admin.accounts.approve', $account) }}">
                                    @csrf
                                    <button type="submit" class="font-medium text-accent hover:underline">{{ $account->status === \App\Enums\UserStatus::Pending ? '승인' : '다시 사용' }}</button>
                                </form>
                            @endif
                            @if ($account->status !== \App\Enums\UserStatus::Suspended && ! $me)
                                <form method="post" action="{{ route('admin.accounts.suspend', $account) }}" x-data @submit="if (! confirm('{{ $account->status === \App\Enums\UserStatus::Pending ? '가입 신청을 거절' : '이용 정지' }}할까요?')) $event.preventDefault()">
                                    @csrf
                                    <button type="submit" class="text-danger hover:underline">{{ $account->status === \App\Enums\UserStatus::Pending ? '거절' : '정지' }}</button>
                                </form>
                            @endif
                        </span>
                    </div>
                @empty
                    <p class="border-b border-line py-16 text-center text-sm text-muted">해당하는 관리자 계정이 없습니다.</p>
                @endforelse
            </div>
            {{ $accounts->links() }}
        </div>
    </div>
@endsection
