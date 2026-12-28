@extends('layouts.admin')

@php
    $projectStatus = $project->status;
    $badges = [
        'reviews' => $project->pending_reviews_count,
        'issues' => $project->open_issues_count,
        'maintenance' => $project->open_maintenance_count,
    ];
@endphp

@section('title', $project->title)

@section('content')
    <x-admin.page-header crumb="ADMIN / 06 · PROJECTS › DETAIL" title="Project" :tagline="$project->title" :description="$project->customer->name.($project->customer->company ? ' · '.$project->customer->company : '').' · '.$project->customer->email">
        <a href="{{ $listUrl }}" class="pj-btn pj-btn-ghost">목록</a>
        <a href="{{ route('admin.projects.edit', $project) }}" class="pj-btn pj-btn-primary">수정</a>
    </x-admin.page-header>

    {{-- 요약 --}}
    <section class="mt-8 grid gap-x-14 gap-y-6 lg:grid-cols-[1fr_1fr]" aria-label="프로젝트 요약">
        <dl class="pj-dl">
            <div><dt>상태</dt><dd>@if ($projectStatus)<x-admin.status :tone="$projectStatus->tone()">{{ $projectStatus->label() }}</x-admin.status>@endif</dd></div>
            <div><dt>현재 단계</dt><dd>{{ sprintf('%02d', $project->current_step->value) }} · {{ $project->current_step->label() }}</dd></div>
            <div>
                <dt>진행률</dt>
                <dd class="flex items-center justify-end gap-3">
                    <div class="w-32"><div class="pj-bar" role="progressbar" aria-valuenow="{{ $project->progress }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $project->progress }}%"></span></div></div>
                    <span class="shrink-0 font-mono text-xs">{{ $project->progress }}%</span>
                </dd>
            </div>
            <div><dt>담당자</dt><dd>{{ $project->manager?->name ?? '미지정' }}</dd></div>
            <div><dt>킥오프 · 오픈</dt><dd class="font-mono text-xs">{{ $project->kickoff_on?->format('Y.m.d') ?? '—' }} → {{ $project->opens_on?->format('Y.m.d') ?? '—' }}</dd></div>
        </dl>
        <dl class="pj-dl">
            <div><dt>견적</dt><dd>{{ number_format($project->estimate_amount) }}원 @if ($project->estimate_note)<span class="ml-2 text-muted">{{ $project->estimate_note }}</span>@endif</dd></div>
            <div><dt>스테이징</dt><dd>@if ($project->staging_url)<a href="{{ $project->staging_url }}" target="_blank" rel="noopener" class="text-sub hover:text-white">{{ $project->staging_url }} ↗</a>@else — @endif</dd></div>
            <div><dt>사이트</dt><dd>@if ($project->site_url)<a href="{{ $project->site_url }}" target="_blank" rel="noopener" class="text-sub hover:text-white">{{ $project->site_url }} ↗</a>@else — @endif</dd></div>
            <div><dt>유지보수</dt><dd class="font-mono text-xs">{{ $project->maintenance_starts_on?->format('Y.m.d') ?? '—' }} → {{ $project->maintenance_ends_on?->format('Y.m.d') ?? '—' }}</dd></div>
            <div><dt>응답 대기</dt><dd>{{ $project->pending_reviews_count }}건</dd></div>
        </dl>
    </section>

    {{-- 탭 --}}
    {{-- 좁은 화면에서 현재 탭이 보이게 가로 위치만 맞춤 --}}
    <nav class="relative mt-12 flex gap-x-7 overflow-x-auto border-b border-line" aria-label="프로젝트 항목"
        x-data x-init="const tab = $el.querySelector('[aria-current]'); if (tab) $el.scrollLeft = tab.offsetLeft - ($el.clientWidth - tab.offsetWidth) / 2">
        @foreach ($tabs as $key => $label)
            <x-admin.tab :href="route('admin.projects.show', [$project, 'tab' => $key])" :active="$tab === $key" class="-mb-px">
                <span class="flex items-baseline gap-1.5">
                    {{ $label }}
                    @if (! empty($badges[$key]))
                        <span class="font-mono text-[11px] text-accent">{{ $badges[$key] }}</span>
                    @endif
                </span>
            </x-admin.tab>
        @endforeach
    </nav>

    @if ($errors->any())
        <ul class="mt-6 border border-danger/60 px-4 py-3 text-sm text-danger" role="alert">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif

    <div class="mt-8">
        @include('admin.projects.tabs.'.$tab)
    </div>
@endsection
