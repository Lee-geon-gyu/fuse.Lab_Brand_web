{{-- 검증 실패 안내 (게시판·글·포트폴리오 화면 공용) --}}
@if ($errors->any())
    <div role="alert" class="border border-danger/60 bg-danger/10 px-4 py-3 text-sm text-danger">
        <ul class="flex flex-col gap-1">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
