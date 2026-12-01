{{-- Slogan (333:11467): 문장 + 흩어진 점 --}}
<section id="slogan" class="slogan" x-data="dotField" aria-label="fuse.lab 슬로건">
    <div class="slogan__stage">
        <canvas class="slogan__dots" x-ref="canvas" aria-hidden="true"></canvas>
        <p class="slogan__text" data-reveal>
            <span>{{ slot('home.slogan.lead', "We don't stop at") }}</span><span class="slogan__art" aria-hidden="true"><img src="{{ asset('images/home/slogan-art.webp') }}" alt="" width="512" height="512" loading="lazy"></span><span>. </span>
            <span class="slogan__dim">{{ slot('home.slogan.rest1', 'We build') }} <em>{{ slot('home.slogan.italic', 'systems') }}</em> {{ slot('home.slogan.rest2', 'that actually work') }}</span><span class="slogan__dot">.</span>
        </p>
    </div>
</section>
