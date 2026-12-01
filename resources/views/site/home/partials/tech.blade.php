{{-- Tech Stack (333:14871): 도구 아이콘 마퀴 --}}
@php
    $tools = [
        ['name' => 'Figma', 'file' => 'tech-figma.svg', 'h' => 155],
        ['name' => 'Photoshop', 'file' => 'tech-photoshop.svg', 'h' => 125],
        ['name' => 'Blender', 'file' => 'tech-blender.svg', 'h' => 140],
        ['name' => 'Illustrator', 'file' => 'tech-illustrator.svg', 'h' => 125],
        ['name' => 'Premiere Pro', 'file' => 'tech-premiere.svg', 'h' => 125],
        ['name' => 'PHP', 'file' => 'tech-php.svg', 'h' => 125],
        ['name' => 'Three.js', 'file' => 'tech-threejs.svg', 'h' => 125],
    ];
    $bars = [2, 3, 1, 2, 3, 2, 1, 2, 4, 2, 3, 1, 2, 2, 1, 1, 2, 2, 4, 4, 2, 2, 3, 3, 1, 1];
@endphp
<section id="tech" class="tech" aria-labelledby="tech-title">
    <div class="tech__head" data-reveal>
        <div>
            <h2 id="tech-title" class="home-title">{{ slot('home.tech.title', 'Tech Stack') }}</h2>
            <p class="home-sub mt-[18px]">{{ slot('home.tech.sub', 'Our development skills.') }}</p>
        </div>
        <div class="tech__bars max-md:hidden" aria-hidden="true">
            @foreach ($bars as $width)
                <i style="--w: {{ $width }}px"></i>
            @endforeach
        </div>
    </div>

    <div class="tech__deco" aria-hidden="true">
        <img src="{{ asset('images/home/tech-design-code.svg') }}" alt="" loading="lazy">
    </div>

    <div class="tech__marquee swiper" x-data="techMarquee" aria-label="사용 도구">
        <div class="tech__track swiper-wrapper">
            @foreach ([false, true] as $copy)
                @foreach ($tools as $tool)
                    <div class="tech__card swiper-slide" style="--h: {{ $tool['h'] }}" @if ($copy) aria-hidden="true" @endif>
                        <img src="{{ asset('images/home/'.$tool['file']) }}" alt="{{ $copy ? '' : $tool['name'] }}" loading="lazy">
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>
</section>
