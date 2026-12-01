{{-- 팀원 카드 (Team/MemberCard 528×528). 카드 안쪽 줄(서명 + 본문)이 아래 100px 띄운 채 바닥에 놓이고,
     $center 면 서명이 본문 높이의 세로 가운데에 놓임 (시안 MEMBER 03) --}}
<article class="member {{ $center ? 'member--center' : '' }}" data-reveal>
    <div class="member__row">
        <img src="{{ asset('images/home/'.$sign) }}" alt="" class="member__sign" style="--sign-w: {{ $signWidth }}px" loading="lazy">
        <div class="member__body">
            <div class="member__meta">
                <span>MEMBER {{ $no }}</span>
                <span class="home-bars home-bars--wide" style="--bars: url('{{ asset('images/home/barcode-bars.svg') }}')" aria-hidden="true"></span>
            </div>
            <h3 class="member__name truncate">{{ $name }}</h3>
            <p class="member__desc">{{ $desc }}</p>
        </div>
    </div>
</article>
