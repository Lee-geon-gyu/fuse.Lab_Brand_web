@extends('layouts.admin')

@section('title', '고객 프로젝트')

@php
    use App\Enums\ProjectStatus;
    $total = $counts->sum();
@endphp

@section('content')
    <x-admin.page-header crumb="ADMIN / 06 · PROJECTS" title="Projects" tagline="Every client, in step." :description="'고객 프로젝트 · 총 '.$total.'건'">
        <a href="{{ route('admin.projects.create') }}" class="pj-btn pj-btn-primary">새 프로젝트</a>
    </x-admin.page-header>

    <div class="mt-10 flex flex-wrap items-end justify-between gap-x-8 gap-y-5">
        <nav class="flex flex-wrap gap-x-7 gap-y-3" aria-label="상태">
            <x-admin.tab :href="route('admin.projects.index', array_filter(['q' => $q]))" :active="! $status">전체 {{ $total }}</x-admin.tab>
            @foreach (ProjectStatus::cases() as $case)
                <x-admin.tab :href="route('admin.projects.index', array_filter(['status' => $case->value, 'q' => $q]))" :active="$status === $case">{{ $case->label() }} {{ $counts[$case->value] ?? 0 }}</x-admin.tab>
            @endforeach
        </nav>

        <form method="get" action="{{ route('admin.projects.index') }}" class="flex w-full items-center gap-3 sm:w-auto">
            @if ($status)
                <input type="hidden" name="status" value="{{ $status->value }}">
            @endif
            <label class="flex min-w-0 flex-1 items-center gap-2 border-b border-line-strong focus-within:border-white sm:w-[320px] sm:flex-none">
                <span class="text-sm text-muted" aria-hidden="true">⌕</span>
                <input type="search" name="q" value="{{ $q }}" placeholder="고객 · 프로젝트명 검색" aria-label="검색" class="min-w-0 flex-1 bg-transparent py-3 text-sm text-white placeholder:text-muted focus:outline-none">
            </label>
            <button type="submit" class="pj-btn pj-btn-ghost">검색</button>
            @if ($q !== '' || $status)
                <a href="{{ route('admin.projects.index') }}" class="pj-btn pj-btn-ghost">초기화</a>
            @endif
        </form>
    </div>

    <div class="mt-8 overflow-x-auto">
        <table class="pj-table min-w-[960px]">
            <thead>
                <tr>
                    <th scope="col" class="w-[18%]">고객</th>
                    <th scope="col">프로젝트명</th>
                    <th scope="col" class="w-[15%]">현재 단계</th>
                    <th scope="col" class="w-[12%]">진행률</th>
                    <th scope="col" class="w-[100px]">오픈일</th>
                    <th scope="col" class="w-[84px] text-center">응답 대기</th>
                    <th scope="col" class="w-[84px]">상태</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($projects as $project)
                    @php $projectStatus = $project->status; @endphp
                    <tr class="relative">
                        <td class="max-w-0">
                            <p class="truncate" title="{{ $project->customer->name }}">{{ $project->customer->name }}</p>
                            <p class="truncate font-mono text-[11px] text-muted" title="{{ $project->customer->company ?: $project->customer->email }}">{{ $project->customer->company ?: $project->customer->email }}</p>
                        </td>
                        <td class="max-w-0">
                            <a href="{{ route('admin.projects.show', $project) }}" class="block truncate font-medium after:absolute after:inset-0" title="{{ $project->title }}">{{ $project->title }}</a>
                        </td>
                        <td class="max-w-0 truncate text-sub" title="{{ $project->current_step->label() }}">
                            <span class="mr-1.5 font-mono text-[11px] text-muted">{{ sprintf('%02d', $project->current_step->value) }}</span>{{ $project->current_step->label() }}
                        </td>
                        <td>
                            <div class="flex items-center gap-2.5">
                                <div class="pj-bar" role="progressbar" aria-valuenow="{{ $project->progress }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $project->progress }}%"></span></div>
                                <span class="w-9 shrink-0 text-right font-mono text-[11px] text-sub">{{ $project->progress }}%</span>
                            </div>
                        </td>
                        <td class="font-mono text-[12px] whitespace-nowrap text-sub">{{ $project->opens_on?->format('y.m.d') ?? '—' }}</td>
                        <td class="text-center">
                            @if ($project->pending_reviews_count)
                                <x-admin.status tone="accent">{{ $project->pending_reviews_count }}건</x-admin.status>
                            @else
                                <span class="font-mono text-xs text-muted">0</span>
                            @endif
                        </td>
                        <td>
                            @if ($projectStatus)
                                <x-admin.status :tone="$projectStatus->tone()">{{ $projectStatus->label() }}</x-admin.status>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-16 text-center text-sm text-muted">{{ $q !== '' || $status ? '조건에 맞는 프로젝트가 없습니다.' : '아직 프로젝트가 없습니다. 새 프로젝트를 만들어 보세요.' }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-8">{{ $projects->links() }}</div>
@endsection
