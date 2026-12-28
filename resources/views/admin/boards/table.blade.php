{{-- 표(table) 게시판 편집: 열 추가·이름·삭제, 행 추가·순서·삭제, 칸 입력. 시안 없음 → 목록 표 스타일 재사용 --}}
@extends('layouts.admin')

@section('title', $board->name.' 표 편집')

@section('content')
    <div class="flex flex-col gap-10">
        <x-admin.page-header crumb="ADMIN / 04 · BOARDS › TABLE" title="Table" :tagline="$board->name"
            description="열 이름은 비울 수 없습니다. 모든 칸이 빈 행은 저장할 때 빠집니다. 열 12개 · 행 500개 · 칸 1,000자까지.">
            <a href="{{ $listUrl }}" class="ac-btn ac-btn--outline">글 목록</a>
            <a href="{{ route('admin.boards.index') }}" class="ac-btn ac-btn--outline">게시판 관리</a>
            <button type="submit" form="table-form" class="ac-btn">저장</button>
        </x-admin.page-header>

        @include('admin.posts._errors')

        <form id="table-form" method="post" action="{{ route('admin.boards.table.update', $board) }}"
            x-data="boardTable({{ \Illuminate\Support\Js::from($table) }})" x-on:submit="prepare()" class="flex flex-col gap-6" data-guard @if ($errors->any()) data-dirty @endif>
            @csrf @method('PUT')
            <input type="hidden" name="table" x-ref="payload">

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex gap-3">
                    <button type="button" class="ac-btn ac-btn--outline !px-5 !py-2.5 !text-sm" x-on:click="addColumn()" data-touch :disabled="columns.length >= 12">열 추가</button>
                    <button type="button" class="ac-btn ac-btn--outline !px-5 !py-2.5 !text-sm" x-on:click="addRow()" data-touch :disabled="rows.length >= 500">행 추가</button>
                </div>
                <p class="font-mono text-xs text-muted">열 <span x-text="columns.length"></span>개 · 행 <span x-text="rows.length"></span>개</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-line-strong text-xs text-muted">
                            <th class="w-[104px] px-4 pt-3.5 pb-3 text-left font-normal">순서</th>
                            <template x-for="(col, c) in columns" :key="col.key">
                                <th class="px-2 pt-3.5 pb-3 text-left font-normal">
                                    <div class="flex items-center gap-2">
                                        <input type="text" x-model="col.label" maxlength="100" placeholder="열 이름" aria-label="열 이름" class="ac-cellinput !font-medium">
                                        <button type="button" class="shrink-0 text-[13px] text-danger hover:underline" x-on:click="removeColumn(c)" data-touch :disabled="columns.length <= 1" aria-label="열 삭제">삭제</button>
                                    </div>
                                </th>
                            </template>
                            <th class="w-[56px]"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(row, r) in rows" :key="row.uid">
                            <tr class="border-b border-line">
                                <td class="px-4 py-2.5">
                                    <span class="flex items-center gap-3 whitespace-nowrap">
                                        <span class="font-mono text-[13px] text-muted" x-text="String(r + 1).padStart(2, '0')"></span>
                                        <span class="ac-move">
                                            <button type="button" x-on:click="moveRow(r, -1)" data-touch :disabled="r === 0" aria-label="위로">▲</button>
                                            <button type="button" x-on:click="moveRow(r, 1)" data-touch :disabled="r === rows.length - 1" aria-label="아래로">▼</button>
                                        </span>
                                    </span>
                                </td>
                                <template x-for="col in columns" :key="col.key">
                                    <td class="px-2 py-2.5"><input type="text" class="ac-cellinput" maxlength="1000" x-model="row.cells[col.key]" :aria-label="col.label"></td>
                                </template>
                                <td class="px-2 py-2.5 text-right"><button type="button" class="text-[13px] text-danger hover:underline" x-on:click="removeRow(r)" data-touch>삭제</button></td>
                            </tr>
                        </template>
                        <tr x-show="rows.length === 0"><td :colspan="columns.length + 2" class="px-4 py-12 text-center text-sm text-muted">행이 없습니다. '행 추가' 를 눌러 시작하세요.</td></tr>
                    </tbody>
                </table>
            </div>
        </form>
    </div>
@endsection
