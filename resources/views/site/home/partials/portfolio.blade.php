{{-- Portfolio story (333:14692): 메인 게시판(portfolio)의 공개 포트폴리오를 큰 슬라이드로. 시안은 스웨티 한 장 --}}
@php
    $indexUrl = route('portfolio.index');
@endphp
<section id="portfolio" class="story" x-data="storySlider" aria-label="{{ slot('home.portfolio.label', '포트폴리오 스토리') }}">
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
                    $lead = array_values(array_filter([$portfolio->subtitle, ...preg_split('/\R/', (string) $portfolio->headline)]));
                    $keywords = collect($portfolio->keywords ?: $portfolio->categories ?: [])->take(3)->implode(' / ');
                    $word = preg_match('/^[\x20-\x7e]+$/', $portfolio->title) ? $portfolio->title : str_replace('-', ' ', $portfolio->slug);
                @endphp
                <article class="story__slide swiper-slide">
                    @if ($image)
                        <img src="{{ $image }}" alt="" class="story__bg" @if (! $loop->first) loading="lazy" @endif>
                    @endif
                    <div class="story__shade"></div>
                    <div class="story__body">
                        <p class="story__lead">{{ implode("\n", $lead) }}</p>
                        <div class="story__info">
                            <div>
                                <h2 class="story__title line-clamp-2" title="{{ $portfolio->title }}">{{ $portfolio->title }}</h2>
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
                            <div class="story__actions">
                                <a href="{{ $detailUrl }}" class="story__btn story__btn--ghost">{{ slot('home.portfolio.details', 'Project Details') }}</a>
                                <a href="{{ $indexUrl }}" class="story__btn">{{ slot('home.portfolio.all', 'All Projects') }}</a>
                            </div>
                        </div>
                        <p class="story__word" aria-hidden="true">{{ $word }}</p>
                    </div>
                </article>
            @endforeach
            </div>
        </div>

        @if ($portfolios->count() > 1)
            <div class="story__nav">
                <button type="button" class="story__arrow" @click="go(index - 1)" aria-label="이전 프로젝트">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="square"><path d="M15 5l-7 7 7 7"/></svg>
                </button>
                <span class="home-mono text-white!" x-text="label()" aria-live="polite">01 / {{ str_pad((string) $portfolios->count(), 2, '0', STR_PAD_LEFT) }}</span>
                <button type="button" class="story__arrow" @click="go(index + 1)" aria-label="다음 프로젝트">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="square"><path d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        @endif
    @endif
</section>
