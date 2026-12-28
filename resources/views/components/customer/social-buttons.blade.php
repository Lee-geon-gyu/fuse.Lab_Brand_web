{{--
    간편 로그인·가입 영역: 구분선 + 카카오/구글 버튼 + 안내. $providers 는 보여 줄 간편 로그인 목록 (시안대로 키 설정과 상관없이 항상 그림)
    - mode: login(로그인) · register(가입)
--}}
@props(['providers' => [], 'mode' => 'login'])
@if (count($providers) > 0)
    @php
        $labels = $mode === 'login'
            ? ['kakao' => '카카오 로그인', 'google' => 'Google 로그인']
            : ['kakao' => '카카오로 가입', 'google' => 'Google로 가입'];
    @endphp
    <div class="flex items-center gap-4 pt-10 pb-5" role="separator">
        <span class="h-px min-w-px flex-1 bg-line"></span>
        <span class="text-[13px] leading-[1.2] tracking-[-0.26px] whitespace-nowrap text-muted">{{ $mode === 'login' ? '간편 로그인' : '간편 가입' }}</span>
        <span class="h-px min-w-px flex-1 bg-line"></span>
    </div>
    <div class="flex flex-col gap-3 sm:flex-row">
        @foreach ($providers as $provider)
            <x-customer.oauth-button :provider="$provider" :href="route('social.redirect', $provider)">{{ $labels[$provider] }}</x-customer.oauth-button>
        @endforeach
    </div>
    <p class="pt-4 text-[13px] leading-[1.6] tracking-[-0.26px] text-muted">
        {{ $mode === 'login'
            ? '프로젝트는 의뢰하신 이메일 계정에 연결됩니다. 간편 로그인 계정의 이메일이 다르면 의뢰 이메일로 로그인·가입하거나 문의해 주세요.'
            : '프로젝트는 의뢰하신 이메일 계정에 연결됩니다. 간편 가입 계정의 이메일이 다르면 의뢰 이메일로 가입하거나 문의해 주세요.' }}
    </p>
@endif
