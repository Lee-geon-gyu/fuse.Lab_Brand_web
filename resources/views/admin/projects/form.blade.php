@extends('layouts.admin')

@php
    use App\Enums\ProjectStatus;
    $editing = $project->exists;
    $oldEmail = old('customer_email', $project->customer?->email ?? '');
    $field = fn (string $name, $default = null) => old($name, $default);
@endphp

@section('title', $editing ? '프로젝트 수정' : '새 프로젝트')

@section('content')
    <x-admin.page-header
        :crumb="'ADMIN / 06 · PROJECTS › '.($editing ? 'EDIT' : 'NEW')"
        :title="$editing ? 'Edit project' : 'New project'"
        :tagline="$editing ? $project->title : 'Start with a client.'"
        description="고객 이메일로 기존 고객을 고르거나 새 고객 계정을 만들어 초대합니다. 만들면 7개 단계가 자동으로 생깁니다." />

    <form method="post" action="{{ $editing ? route('admin.projects.update', $project) : route('admin.projects.store') }}" class="mt-10 flex flex-col gap-10" data-guard @if ($errors->any()) data-dirty @endif>
        @csrf
        @if ($editing)
            @method('put')
        @endif

        <div class="grid gap-x-14 gap-y-9 lg:grid-cols-2">
            {{-- 고객 --}}
            <section class="flex flex-col gap-7" x-data="projectCustomer({{ Js::from(['customers' => $customers, 'email' => $oldEmail, 'name' => old('customer_name', '')]) }})">
                <h2 class="pj-section-title">Client<em>Who is it for.</em></h2>

                <div>
                    <label class="pj-label" for="customer_email">고객 이메일<span class="pj-req">*</span></label>
                    <input id="customer_email" type="email" name="customer_email" x-model="email" list="customer-options" required maxlength="255" autocomplete="off" placeholder="client@example.com" class="pj-input">
                    <datalist id="customer-options">
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->email }}">{{ $customer->name }}{{ $customer->company ? ' · '.$customer->company : '' }}</option>
                        @endforeach
                    </datalist>
                    <template x-if="matched">
                        <p class="pj-hint !text-sub" x-text="'기존 고객: ' + matched.name + (matched.company ? ' · ' + matched.company : '')"></p>
                    </template>
                    <template x-if="isNew">
                        <p class="pj-hint !text-accent">등록되지 않은 이메일입니다. 고객 계정을 만들고 비밀번호 설정 링크를 메일로 보냅니다.</p>
                    </template>
                    @error('customer_email') <span class="pj-error">{{ $message }}</span> @enderror
                </div>

                <div x-show="isNew" x-cloak class="grid gap-7 sm:grid-cols-2">
                    <div>
                        <label class="pj-label" for="customer_name">새 고객 이름<span class="pj-req">*</span></label>
                        <input id="customer_name" type="text" name="customer_name" x-model="name" maxlength="100" class="pj-input">
                        @error('customer_name') <span class="pj-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="pj-label" for="customer_company">회사</label>
                        <input id="customer_company" type="text" name="customer_company" value="{{ $field('customer_company') }}" maxlength="255" class="pj-input">
                        @error('customer_company') <span class="pj-error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </section>

            {{-- 기본 --}}
            <section class="flex flex-col gap-7">
                <h2 class="pj-section-title">Project<em>The basics.</em></h2>

                <div>
                    <label class="pj-label" for="title">프로젝트명<span class="pj-req">*</span></label>
                    <input id="title" type="text" name="title" value="{{ $field('title', $project->title) }}" required maxlength="255" class="pj-input">
                    @error('title') <span class="pj-error">{{ $message }}</span> @enderror
                </div>

                <div class="grid gap-7 sm:grid-cols-2">
                    <div>
                        <span class="pj-label">담당자</span>
                        <x-admin.select name="manager_id" class="w-full">
                            <option value="">미지정</option>
                            @foreach ($managers as $manager)
                                <option value="{{ $manager->id }}" @selected((string) $field('manager_id', $project->manager_id) === (string) $manager->id)>{{ $manager->name }}</option>
                            @endforeach
                        </x-admin.select>
                        @error('manager_id') <span class="pj-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <span class="pj-label">상태</span>
                        <x-admin.select name="status" class="w-full">
                            @foreach (ProjectStatus::cases() as $case)
                                <option value="{{ $case->value }}" @selected($field('status', $project->status->value) === $case->value)>{{ $case->label() }}</option>
                            @endforeach
                        </x-admin.select>
                        @error('status') <span class="pj-error">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="grid gap-7 sm:grid-cols-2">
                    <div>
                        <label class="pj-label" for="kickoff_on">킥오프일</label>
                        <input id="kickoff_on" type="date" name="kickoff_on" value="{{ $field('kickoff_on', $project->kickoff_on?->format('Y-m-d')) }}" class="pj-input">
                        @error('kickoff_on') <span class="pj-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="pj-label" for="opens_on">오픈일</label>
                        <input id="opens_on" type="date" name="opens_on" value="{{ $field('opens_on', $project->opens_on?->format('Y-m-d')) }}" class="pj-input">
                        @error('opens_on') <span class="pj-error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </section>

            {{-- 견적 --}}
            <section class="flex flex-col gap-7">
                <h2 class="pj-section-title">Estimate<em>Scope and cost.</em></h2>
                <div class="grid gap-7 sm:grid-cols-[200px_1fr]">
                    <div>
                        <label class="pj-label" for="estimate_amount">견적 금액 (원)</label>
                        <input id="estimate_amount" type="text" inputmode="numeric" name="estimate_amount" value="{{ $field('estimate_amount', $project->estimate_amount ? number_format($project->estimate_amount) : '') }}" placeholder="12,000,000" class="pj-input font-mono">
                        @error('estimate_amount') <span class="pj-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="pj-label" for="estimate_note">견적 메모</label>
                        <input id="estimate_note" type="text" name="estimate_note" value="{{ $field('estimate_note', $project->estimate_note) }}" maxlength="255" placeholder="부가세 별도, 호스팅 제외" class="pj-input">
                        @error('estimate_note') <span class="pj-error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </section>

            {{-- 주소·유지보수 --}}
            <section class="flex flex-col gap-7">
                <h2 class="pj-section-title">Links<em>Staging and live.</em></h2>
                <div class="grid gap-7 sm:grid-cols-2">
                    <div>
                        <label class="pj-label" for="staging_url">스테이징 주소</label>
                        <input id="staging_url" type="url" name="staging_url" value="{{ $field('staging_url', $project->staging_url) }}" maxlength="255" placeholder="https://staging.example.com" class="pj-input">
                        @error('staging_url') <span class="pj-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="pj-label" for="site_url">사이트 주소</label>
                        <input id="site_url" type="url" name="site_url" value="{{ $field('site_url', $project->site_url) }}" maxlength="255" placeholder="https://example.com" class="pj-input">
                        @error('site_url') <span class="pj-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="pj-label" for="maintenance_starts_on">유지보수 시작일</label>
                        <input id="maintenance_starts_on" type="date" name="maintenance_starts_on" value="{{ $field('maintenance_starts_on', $project->maintenance_starts_on?->format('Y-m-d')) }}" class="pj-input">
                        @error('maintenance_starts_on') <span class="pj-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="pj-label" for="maintenance_ends_on">유지보수 종료일</label>
                        <input id="maintenance_ends_on" type="date" name="maintenance_ends_on" value="{{ $field('maintenance_ends_on', $project->maintenance_ends_on?->format('Y-m-d')) }}" class="pj-input">
                        @error('maintenance_ends_on') <span class="pj-error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </section>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-line pt-6">
            <div>
                @if ($editing)
                    <button type="submit" form="project-delete" class="ac-btn ac-btn--danger" onclick="return confirm('프로젝트와 단계·업데이트·산출물·확인 요청이 모두 삭제됩니다. 삭제할까요?')">삭제</button>
                @endif
            </div>
            <div class="flex gap-3">
                <a href="{{ $editing ? route('admin.projects.show', $project) : $listUrl }}" class="pj-btn pj-btn-ghost">{{ $editing ? '취소' : '목록' }}</a>
                <button type="submit" class="pj-btn pj-btn-primary">{{ $editing ? '저장' : '프로젝트 만들기' }}</button>
            </div>
        </div>
    </form>

    @if ($editing)
        <form id="project-delete" method="post" action="{{ route('admin.projects.destroy', $project) }}">
            @csrf
            @method('delete')
        </form>
    @endif
@endsection
