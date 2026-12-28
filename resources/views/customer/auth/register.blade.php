{{-- 고객 회원가입 (Figma 333:16285) --}}
@extends('layouts.customer-auth')

@section('title', '회원가입')
@section('caption', slot('register.visual.caption', '기획부터 오픈까지, 모든 단계를 함께 확인합니다.'))

@section('customer')
    @php
        $oldInput = session()->hasOldInput();
        $state = [
            'email' => old('email', ''),
            'codeSent' => $oldInput && ! $errors->has('email') && (filled(old('email_code')) || $errors->has('email_code')),
            'terms' => (bool) old('terms'),
            'privacy' => (bool) old('privacy'),
            'marketing' => (bool) old('marketing'),
            'codeUrl' => route('register.email-code'),
        ];
    @endphp

    <div x-data="registerForm(@js($state))">
        <x-customer.auth-heading :title="slot('register.title', 'Sign up')" :tagline="slot('register.tagline', 'Start with your project.')"
            :loose="true" :lead="slot('register.lead', '의뢰 시 등록한 이메일로 가입하면 진행 중인 프로젝트가 자동으로 연결됩니다.')" />

        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf
            <div class="flex flex-col gap-7">
                <x-customer.input name="name" label="이름" placeholder="이름" autocomplete="name" required />

                <div>
                    <div class="flex items-start gap-3">
                        <x-customer.input name="email" type="email" label="이메일" placeholder="의뢰 시 등록한 이메일" autocomplete="username"
                            x-model="email" class="flex-1" required />
                        <x-customer.button class="mt-[29px] shrink-0 px-5 sm:px-7" variant="outline" x-bind:disabled="sending"
                            @click="requestCode()"><span x-text="codeSent ? '재요청' : '인증 요청'">인증 요청</span></x-customer.button>
                    </div>
                    <p x-cloak x-show="note" x-text="note" role="status" class="pt-2 text-[13px] leading-[1.2] tracking-[-0.26px]"
                        :class="noteError ? 'text-danger' : 'text-white/70'"></p>
                </div>

                <div x-cloak x-show="codeSent">
                    <x-customer.input name="email_code" label="인증 코드" placeholder="메일로 받은 6자리 숫자" inputmode="numeric" maxlength="6"
                        autocomplete="one-time-code" helper="메일로 받은 인증 코드를 10분 안에 입력해 주세요." required />
                </div>

                <x-customer.input name="password" type="password" label="비밀번호" autocomplete="new-password"
                    helper="영문 · 숫자 · 특수문자 포함 8자 이상" required />
                <x-customer.input name="password_confirmation" type="password" label="비밀번호 확인" autocomplete="new-password" required />
                <x-customer.input name="phone" type="tel" label="연락처" placeholder="010-0000-0000" autocomplete="tel" required />
                <x-customer.input name="company" label="회사명 (선택)" placeholder="회사명 또는 브랜드명" autocomplete="organization" />
            </div>

            <fieldset class="flex flex-col pt-10">
                <legend class="sr-only">약관 동의</legend>
                <div class="flex pb-4">
                    <x-customer.checkbox class="text-base font-medium tracking-[-0.32px] text-white" x-bind:checked="allAgreed"
                        @change="toggleAll($event.target.checked)">약관 전체 동의</x-customer.checkbox>
                </div>
                @foreach ([
                    ['key' => 'terms', 'label' => '[필수] 이용약관 동의'],
                    ['key' => 'privacy', 'label' => '[필수] 개인정보 수집 · 이용 동의'],
                    ['key' => 'marketing', 'label' => '[선택] 마케팅 정보 수신 동의'],
                ] as $item)
                    <div class="flex items-center justify-between gap-4 border-t border-line py-3.5">
                        <x-customer.checkbox :name="$item['key']" class="text-sm tracking-[-0.28px] text-sub" x-model="{{ $item['key'] }}">{{ $item['label'] }}</x-customer.checkbox>
                        <button type="button" class="shrink-0 text-[13px] tracking-[-0.26px] text-muted underline decoration-from-font transition-colors hover:text-white"
                            @click="$dispatch('open-terms', '{{ $item['key'] }}')">보기</button>
                    </div>
                @endforeach
                @foreach (['terms', 'privacy'] as $key)
                    @error($key)
                        <p class="pt-2 text-[13px] tracking-[-0.26px] text-danger">{{ $message }}</p>
                    @enderror
                @endforeach
            </fieldset>

            <div class="pt-7">
                <x-customer.button type="submit" class="w-full">가입하기</x-customer.button>
            </div>
        </form>

        <x-customer.social-buttons :providers="$socialProviders" mode="register" />

        <p class="flex items-center gap-2.5 pt-10 text-sm leading-[1.2] tracking-[-0.28px]">
            <span class="text-sub">이미 계정이 있으신가요?</span>
            <a href="{{ route('login') }}" class="font-medium text-white underline decoration-from-font">로그인 →</a>
        </p>

        <x-customer.terms-modal />
    </div>
@endsection
