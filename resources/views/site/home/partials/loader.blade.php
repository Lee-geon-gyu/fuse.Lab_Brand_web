{{-- 로더 (Figma `loader최종` 333:18141): 첫 방문에만 보임 (loader-gate 가 정함). 연출은 resources/js/site/stage/loader.js --}}
<div class="intro" aria-hidden="true">
    <canvas class="intro__rain"></canvas>
    <div class="intro__glow"></div>
    <div class="intro__center">
        <p class="intro__text">fuse.lab loading . . . <b class="intro__count">0%</b></p>
        <div class="intro__bar">
            @foreach ([0.2, 0.4, 0.5, 0.6, 0.8, 1, 1, 0.8, 0.6, 0.5, 0.4, 0.2] as $tone)
                <i style="--tone: {{ $tone }}"></i>
            @endforeach
        </div>
    </div>
</div>
