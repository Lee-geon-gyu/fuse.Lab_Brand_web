{{-- 계정 설정 (디자인 없음 — 마이페이지 스타일 재사용): 프로필 · 알림 · 비밀번호 --}}
@extends('layouts.customer', ['active' => 'account'])

@section('title', '계정 설정')

@section('customer')
    @php
        $profileOld = old('_form') === 'profile';
        $notifyEmail = $profileOld ? (bool) old('notify_email') : $user->notify_email;
        $notifyKakao = $profileOld ? (bool) old('notify_kakao') : $user->notify_kakao;
        $marketing = $profileOld ? (bool) old('marketing') : $user->marketing_agreed_at !== null;
    @endphp

    <div class="px-5 pt-12 pb-24 md:px-10 xl:px-30 xl:pt-[72px] xl:pb-[140px]">
        <h1 class="flex flex-wrap items-baseline gap-x-4 pb-12 leading-[1.2]">
            <span class="font-display text-[40px] font-semibold tracking-[-1.6px] text-white xl:text-[56px] xl:tracking-[-2.24px]">Account</span>
            <span class="font-serif text-xl text-sub italic xl:text-2xl">{{ slot('account.tagline', 'Your settings.') }}</span>
        </h1>

        @if (session('status'))
            <p class="mb-10 rounded-[10px] border border-line-strong px-4 py-3 text-sm leading-[1.2] text-white" role="status">{{ session('status') }}</p>
        @endif

        <div class="grid gap-x-16 gap-y-16 border-t border-line pt-12 lg:grid-cols-2 xl:gap-x-[162px] xl:pt-[72px]">
            {{-- 프로필 · 알림 --}}
            <form method="POST" action="{{ route('customer.account.update') }}" novalidate data-guard class="flex min-w-0 flex-col">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="profile">

                <x-customer.section-title title="Profile" :tagline="slot('account.profile.tagline', 'About you.')" />
                <div class="flex flex-col gap-7">
                    <x-customer.input name="name" label="이름" :value="$user->name" autocomplete="name" required />
                    <div class="flex flex-col gap-2">
                        <span class="text-[15px] leading-[1.2] font-medium tracking-[-0.3px] text-white">이메일</span>
                        <p class="flex h-[52px] items-center border-b border-white/15 text-base tracking-[-0.32px] text-white/60" title="{{ $user->email }}">
                            <span class="truncate">{{ $user->email }}</span>
                        </p>
                        <p class="text-[13px] leading-[1.2] tracking-[-0.26px] text-white/45">이메일은 프로젝트 연결에 쓰이므로 직접 바꿀 수 없습니다. 변경이 필요하면 문의해 주세요.</p>
                    </div>
                    <x-customer.input name="phone" type="tel" label="연락처" :value="$user->phone" placeholder="010-0000-0000" autocomplete="tel" />
                    <x-customer.input name="company" label="회사명 (선택)" :value="$user->company" placeholder="회사명 또는 브랜드명" autocomplete="organization" />
                </div>

                <div class="flex flex-col pt-10" role="group" aria-labelledby="notify-title">
                    <p id="notify-title" class="pb-4 text-[15px] leading-[1.2] font-medium tracking-[-0.3px] text-white">알림 수신</p>
                    @foreach ([
                        ['name' => 'notify_email', 'label' => '이메일 알림', 'checked' => $notifyEmail],
                        ['name' => 'notify_kakao', 'label' => '카카오 알림톡', 'checked' => $notifyKakao],
                        ['name' => 'marketing', 'label' => '마케팅 정보 수신 동의', 'checked' => $marketing],
                    ] as $item)
                        <div class="border-t border-line py-3.5">
                            <x-customer.checkbox :name="$item['name']" :checked="$item['checked']" class="text-sm tracking-[-0.28px] text-sub">{{ $item['label'] }}</x-customer.checkbox>
                        </div>
                    @endforeach
                </div>

                <div class="pt-7">
                    <x-customer.button type="submit" class="w-full sm:w-auto">저장하기</x-customer.button>
                </div>
            </form>

            {{-- 비밀번호 · 연결된 로그인 --}}
            <div class="flex min-w-0 flex-col gap-16">
                <form id="password" method="POST" action="{{ route('customer.account.password') }}" novalidate data-guard class="flex scroll-mt-24 flex-col">
                    @csrf
                    @method('PUT')

                    <x-customer.section-title title="Password" :tagline="slot('account.password.tagline', 'Keep it safe.')" />
                    @unless ($hasPassword)
                        <p class="pb-7 text-[15px] leading-[1.6] tracking-[-0.3px] text-sub">간편 로그인으로 가입한 계정입니다. 비밀번호를 정하면 이메일로도 로그인할 수 있습니다.</p>
                    @endunless
                    <div class="flex flex-col gap-7">
                        @if ($hasPassword)
                            <x-customer.input name="current_password" type="password" label="현재 비밀번호" autocomplete="current-password" required />
                        @endif
                        <x-customer.input name="password" type="password" label="{{ $hasPassword ? '새 비밀번호' : '비밀번호' }}" autocomplete="new-password"
                            helper="영문 · 숫자 · 특수문자 포함 8자 이상" required />
                        <x-customer.input name="password_confirmation" type="password" label="비밀번호 확인" autocomplete="new-password" required />
                    </div>
                    <div class="pt-7">
                        <x-customer.button type="submit" variant="outline" class="w-full sm:w-auto">{{ $hasPassword ? '비밀번호 변경' : '비밀번호 설정' }}</x-customer.button>
                    </div>
                </form>

                <div class="flex flex-col">
                    <x-customer.section-title title="Sign-in" :tagline="slot('account.signin.tagline', 'Connected accounts.')" />
                    <div class="flex items-center justify-between gap-4 border-t border-line py-4 text-[15px] leading-[1.2] tracking-[-0.3px]">
                        <span class="text-sub">이메일 로그인</span>
                        <span class="font-medium text-white">{{ $hasPassword ? '사용 중' : '비밀번호 미설정' }}</span>
                    </div>
                    @foreach ($linked as $label)
                        <div class="flex items-center justify-between gap-4 border-t border-line py-4 text-[15px] leading-[1.2] tracking-[-0.3px]">
                            <span class="text-sub">{{ $label }}</span>
                            <span class="font-medium text-white">연결됨</span>
                        </div>
                    @endforeach
                    <a href="{{ route('home') }}#contact" class="flex items-center justify-between gap-4 border-t border-line py-4 text-[15px] leading-[1.2] tracking-[-0.3px] transition-colors hover:text-white">
                        <span class="text-sub">이메일 변경 · 탈퇴 문의</span>
                        <span class="font-medium text-white" aria-hidden="true">→</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
