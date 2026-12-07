{{-- Hero (Figma `header` 345:10294): 이미지 자리는 public/motion 의 모션그래픽(히어로용 ?clean=1)이 채움 --}}
<section id="top" class="hero" x-data="heroMotion" aria-label="fuse.lab 소개">
    <div class="hero__stage">
        <div class="hero__media">
            <template x-if="reduced">
                <img src="{{ asset('motion/03-live.png') }}" alt="" class="hero__still" width="1920" height="1080">
            </template>
            <template x-if="!reduced && visible">
                <iframe class="hero__frame" src="{{ asset('motion/index.html') }}?clean=1" title="fuse.lab 브랜드 모션그래픽"
                    loading="eager" tabindex="-1" referrerpolicy="no-referrer"></iframe>
            </template>
            <noscript><img src="{{ asset('motion/03-live.png') }}" alt="" class="hero__still" width="1920" height="1080"></noscript>
            <img src="{{ asset('images/home/hero-cross.svg') }}" alt="" width="20" height="20" class="hero__cross">
        </div>

        <h1 class="hero__wordmark">FUSE.LAB</h1>

        <div class="hero__meta">
            <div class="hero__rule"></div>
            <p class="hero__headline">{{ slot('home.hero.headline', 'From Idea to System.') }}</p>
            <p class="hero__sub">{{ slot('home.hero.sub', '아이디어에서 끝나지 않고, 실제로 작동하는 구조까지 만듭니다.') }}</p>
            <ul class="hero__index home-mono">
                <li>{{ slot('home.hero.index1', '01 WEB') }}</li>
                <li>{{ slot('home.hero.index2', '02 BRAND') }}</li>
                <li>{{ slot('home.hero.index3', '03 UI/UX') }}</li>
            </ul>
            <img src="{{ asset('images/home/barcode-hero.svg') }}" alt="" width="240" height="28" class="hero__barcode">
            <a href="#slogan" class="hero__scroll home-mono">{{ slot('home.hero.scroll', 'SCROLL TO EXPLORE') }}</a>
        </div>
    </div>
</section>
