{{-- 게시판 관리 (Figma 333:17335) --}}
@extends('layouts.admin')

@section('title', '게시판 관리')

@section('content')
    <div class="flex flex-col gap-10">
        <x-admin.page-header crumb="ADMIN / 04" title="Boards" tagline="Structure your content."
            :description="'게시판 생성 · 이름 변경 · 순서 이동 · 삭제 · 총 '.$boards->count().'개'" />

        @include('admin.posts._errors')

        <form method="post" action="{{ route('admin.boards.store') }}" class="flex flex-col gap-5 rounded-xl border border-line bg-surface px-6 py-7 lg:px-8">
            @csrf
            <div class="flex items-baseline gap-2.5">
                <h2 class="font-display text-2xl font-semibold text-white">New board</h2>
                <p class="font-serif text-base text-muted italic">Add a list or a table.</p>
            </div>
            <div class="flex flex-wrap items-end gap-x-6 gap-y-5">
                <div class="flex min-w-[220px] flex-1 flex-col gap-2">
                    <label for="board-key" class="ac-label">키 <b>*</b></label>
                    <input id="board-key" name="key" value="{{ old('key') }}" required maxlength="50" pattern="[a-z0-9\-]+" placeholder="recruit" autocomplete="off" class="ac-input">
                    <p class="ac-hint">영문 소문자·숫자·- (주소에 사용)</p>
                </div>
                <div class="flex min-w-[220px] flex-1 flex-col gap-2">
                    <label for="board-name" class="ac-label">이름 <b>*</b></label>
                    <input id="board-name" name="name" value="{{ old('name') }}" required maxlength="100" placeholder="채용 공고" class="ac-input">
                    <p class="ac-hint">관리자·사이트에 보이는 이름</p>
                </div>
                <fieldset class="flex flex-col gap-2.5 pb-[30px]">
                    <legend class="mb-2.5 text-sm font-medium text-white">유형</legend>
                    <div class="flex gap-5 text-sm">
                        <label class="flex cursor-pointer items-center gap-2 text-sub has-[:checked]:text-white">
                            <input type="radio" name="type" value="list" class="ac-radio" @checked(old('type', 'list') === 'list')> 글 목록
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-sub has-[:checked]:text-white">
                            <input type="radio" name="type" value="table" class="ac-radio" @checked(old('type') === 'table')> 표
                        </label>
                    </div>
                </fieldset>
                <div class="pb-6">
                    <button type="submit" class="ac-btn">게시판 추가</button>
                </div>
            </div>
        </form>

        <div class="overflow-x-auto">
            <div class="min-w-[880px]">
                <div class="ac-head">
                    <p class="ac-cell w-[72px]">순서</p>
                    <p class="ac-cell w-[140px]">키</p>
                    <p class="ac-cell ac-cell--grow">이름</p>
                    <p class="ac-cell w-[120px]">유형</p>
                    <p class="ac-cell w-[80px] text-right">글·행 수</p>
                    <p class="ac-cell w-[140px] text-right">관리</p>
                </div>

                @foreach ($boards as $board)
                    @php
                        $isTable = $board->type === \App\Enums\BoardType::Table;
                        $isPortfolio = $board->type === \App\Enums\BoardType::Portfolio;
                        $count = $isPortfolio ? $board->portfolios_count : $board->posts_count;
                        $fid = 'board-'.$board->id;
                    @endphp
                    <div class="ac-row">
                        <form id="{{ $fid }}-update" method="post" action="{{ route('admin.boards.update', $board) }}" class="hidden">@csrf @method('PUT')</form>
                        <form id="{{ $fid }}-move" method="post" action="{{ route('admin.boards.move', $board) }}" class="hidden">@csrf</form>

                        <div class="ac-cell flex w-[72px] items-center gap-3">
                            <span class="ac-mono text-[13px] text-muted">{{ sprintf('%02d', $loop->iteration) }}</span>
                            <span class="ac-move">
                                <button type="submit" form="{{ $fid }}-move" name="direction" value="up" aria-label="{{ $board->name }} 위로" @disabled($loop->first)>▲</button>
                                <button type="submit" form="{{ $fid }}-move" name="direction" value="down" aria-label="{{ $board->name }} 아래로" @disabled($loop->last)>▼</button>
                            </span>
                        </div>
                        <p class="ac-cell w-[140px] text-sm text-white" title="{{ $board->key }}">{{ $board->key }}</p>
                        <div class="ac-cell ac-cell--grow flex items-center gap-4">
                            <input form="{{ $fid }}-update" name="name" value="{{ old('name_'.$board->id, $board->name) }}" required maxlength="100" aria-label="{{ $board->key }} 이름" class="ac-input ac-input--sm !w-[240px] min-w-0 max-w-full">
                            <button type="submit" form="{{ $fid }}-update" class="shrink-0 text-[13px] text-white hover:underline">이름 저장</button>
                        </div>
                        <div class="ac-cell w-[120px]">
                            <span @class(['ac-pill', 'ac-pill--accent' => $isPortfolio])>{{ $board->type->label() }}</span>
                        </div>
                        <p class="ac-cell w-[80px] text-right text-sm text-white">{{ $count }}{{ $isTable ? '행' : '건' }}</p>
                        <div class="ac-cell flex w-[140px] items-center justify-end gap-3 text-[13px]">
                            @if ($isTable)
                                <a href="{{ route('admin.boards.table.edit', $board) }}" class="text-white hover:underline">표 편집</a>
                            @endif
                            @if ($board->is_system)
                                <span class="text-line-strong">삭제 불가</span>
                            @else
                                <form method="post" action="{{ route('admin.boards.destroy', $board) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-danger hover:underline"
                                        x-data x-on:click="confirm({{ \Illuminate\Support\Js::from('게시판 '.$board->name.' 을(를) 삭제할까요? 글·첨부·표 데이터가 함께 삭제됩니다.') }}) || $event.preventDefault()">삭제</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <p class="text-[13px] text-muted">포트폴리오 게시판(portfolio · portfolio-sub)은 사이트 메인·목록에 고정으로 쓰여 삭제할 수 없습니다. 게시판을 삭제하면 글·첨부 또는 표 데이터도 함께 삭제됩니다.</p>
    </div>
@endsection
