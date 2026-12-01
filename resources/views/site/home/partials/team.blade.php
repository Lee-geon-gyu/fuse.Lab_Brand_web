{{-- Team (333:14943): 서명 이미지 3명 --}}
<section id="team" class="team" aria-labelledby="team-title">
    <img src="{{ asset('images/home/team-eclipse.svg') }}" alt="" class="team__eclipse" aria-hidden="true" loading="lazy">

    <header class="team__head" data-reveal>
        <h2 id="team-title" class="home-title">{{ slot('home.team.title', 'Team') }}</h2>
        <p class="home-sub">{{ slot('home.team.sub', 'Three people, one team.') }}</p>
    </header>

    <div class="team__list">
        @include('site.home.partials.team-member', [
            'no' => '02', 'sign' => 'team-sign-1.svg', 'signWidth' => 178.7, 'center' => false,
            'name' => slot('home.team.1.name', '이건규'),
            'desc' => slot('home.team.1.desc', "브랜드의 방향을\n시각적인 경험으로 설계합니다.", 'multiline'),
        ])
        @include('site.home.partials.team-member', [
            'no' => '01', 'sign' => 'team-sign-2.svg', 'signWidth' => 269, 'center' => false,
            'name' => slot('home.team.2.name', '윤수로'),
            'desc' => slot('home.team.2.desc', "디자인을 반응형\n웹과 인터랙션으로 구현합니다.", 'multiline'),
        ])
        @include('site.home.partials.team-member', [
            'no' => '03', 'sign' => 'team-sign-3.svg', 'signWidth' => 269, 'center' => true,
            'name' => slot('home.team.3.name', '윤진원'),
            'desc' => slot('home.team.3.desc', "웹서비스의 기능과\n데이터 구조를 개발합니다.", 'multiline'),
        ])
    </div>
</section>
