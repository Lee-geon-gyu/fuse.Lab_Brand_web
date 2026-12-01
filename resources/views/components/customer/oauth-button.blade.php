{{--
    간편 로그인 버튼 (Figma Customer/OAuthButton)
    - provider: kakao(노랑) · google(어두운 바탕 + 회색 테두리). href 는 social.redirect 주소
--}}
@props(['provider' => 'kakao', 'href'])
@php
    $google = $provider === 'google';
    $classes = 'flex h-14 min-w-0 flex-1 items-center justify-center gap-2.5 rounded-[10px] px-4 text-base font-medium tracking-[-0.32px] whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent '
        .($google
            ? 'border border-[#8e918f] bg-[#131314] text-[#e3e3e3] hover:bg-[#1f1f21]'
            : 'bg-[#fee500] text-black/85 hover:bg-[#f2d900]');
@endphp
<a href="{{ $href }}" {{ $attributes->class($classes) }}>
    <img src="{{ asset('images/customer/oauth-'.($google ? 'google' : 'kakao').'.svg') }}" alt="" width="20" height="20" class="size-5 shrink-0">
    <span class="truncate">{{ $slot }}</span>
</a>
