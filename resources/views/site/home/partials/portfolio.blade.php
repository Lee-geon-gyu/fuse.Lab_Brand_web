{{-- Portfolio story (333:14692): 메인 게시판(portfolio)의 공개 포트폴리오를 큰 슬라이드로(끌어서 넘김). 시안은 스웨티 한 장 --}}
@php
    $indexUrl = route('portfolio.index');
@endphp
<section id="portfolio" class="story" style="--slides: {{ max(1, $portfolios->count()) }}" x-data="storySlider" aria-label="{{ slot('home.portfolio.label', '포트폴리오 스토리') }}">
    @if ($portfolios->isEmpty())
        <div class="story__empty">
            <div>
                <p class="home-sub">{{ slot('home.portfolio.empty', '곧 새로운 프로젝트가 올라옵니다.') }}</p>
                <a href="{{ $indexUrl }}" class="story__btn mt-8">{{ slot('home.portfolio.all', 'All Projects') }}</a>
            </div>
        </div>
    @else
        <div class="story__track swiper" x-ref="track">
            <div class="swiper-wrapper">
            @foreach ($portfolios as $portfolio)
                @php
                    $image = $portfolio->imageUrl('hero') ?? $portfolio->imageUrl('thumbnail');
                    $detailUrl = Route::has('portfolio.show') ? route('portfolio.show', $portfolio) : $indexUrl;
                    $keywords = collect($portfolio->keywords ?: $portfolio->categories ?: [])->take(3)->implode(' / ');
                    $word = $portfolio->wordmark();
                @endphp
                <article class="story__slide swiper-slide">
                    @if ($image)
                        <img src="{{ $image }}" alt="" class="story__bg" @if (! $loop->first) loading="lazy" @endif>
                    @endif
                    <div class="story__shade"></div>
                    <div class="story__body">
                        {{-- 시안의 영문 3줄 문구는 상세용 subtitle·headline 과 따로 둔 lead 필드. 비어도 왼쪽 칸 자리는 유지 --}}
                        <p class="story__lead">{{ $portfolio->lead }}</p>
                        <div class="story__info">
                            {{-- 제목·태그라인 묶음과 키워드 행은 24px, 그 묶음과 버튼은 48px --}}
                            <div class="story__group">
                                <div>
                                    {{-- 시안은 국문 브랜드명(client). 영문 title 은 아래 큰 외곽선 글자와 상세 워드마크에 씀 --}}
                                    <h2 class="story__title line-clamp-2" title="{{ $portfolio->client ?: $portfolio->title }}">{{ $portfolio->client ?: $portfolio->title }}</h2>
                                    @if ($portfolio->tagline)
                                        <p class="story__tagline">{{ $portfolio->tagline }}</p>
                                    @endif
                                </div>
                                @if ($keywords !== '')
                                    <p class="story__keywords">
                                        <svg class="story__mark" viewBox="0 0 60 40" aria-hidden="true"><path d="M20 0l20 20-20 20L0 20z" fill="#5b18f1"/><path d="M40 0l20 20-20 20-20-20z" fill="#fff"/><path d="M40 12.8l7.2 7.2-7.2 7.2-7.2-7.2z" fill="#5b18f1"/></svg>
                                        <span class="min-w-0 truncate" title="{{ $keywords }}">{{ $keywords }}</span>
                                    </p>
                                @endif
                            </div>
                            <div class="story__actions">
                                <a href="{{ $detailUrl }}" class="story__btn story__btn--ghost">{{ slot('home.portfolio.details', 'Project Details') }}</a>
                                <a href="{{ $indexUrl }}" class="story__btn">{{ slot('home.portfolio.all', 'All Projects') }}</a>
                            </div>
                        </div>
                        <p @class(['story__word', 'story__word--solid' => ! $portfolio->hasLatinWordmark()]) aria-hidden="true">{{ $word }}</p>
                    </div>
                </article>
            @endforeach
            </div>
        </div>
    @endif
</section>
