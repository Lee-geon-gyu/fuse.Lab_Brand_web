{{-- 업데이트 탭: 고객에게 보이는 진행 소식 --}}
@use('App\Enums\ProjectStep')

<div class="grid gap-x-14 gap-y-10 lg:grid-cols-[minmax(0,1fr)_380px]">
    <section>
        <h2 class="pj-section-title">Updates<em>Latest first.</em></h2>
        <ul class="mt-6 border-t border-line">
            @forelse ($updates as $update)
                <li class="flex items-start justify-between gap-6 border-b border-line py-5">
                    <div class="min-w-0">
                        <p class="font-mono text-[11px] text-muted">{{ $update->created_at->format('Y.m.d H:i') }} · {{ sprintf('%02d', $update->step_no->value) }} {{ $update->step_no->label() }}</p>
                        <p class="mt-2 text-[15px] font-medium text-white">{{ $update->title }}</p>
                        @if ($update->body)
                            <p class="mt-2 text-sm leading-7 whitespace-pre-line text-sub">{{ $update->body }}</p>
                        @endif
                    </div>
                    <form method="post" action="{{ route('admin.projects.updates.destroy', [$project, $update]) }}" onsubmit="return confirm('업데이트를 삭제할까요?')">
                        @csrf
                        @method('delete')
                        <button type="submit" class="pj-link-danger">삭제</button>
                    </form>
                </li>
            @empty
                <li class="border-b border-line py-12 text-center text-sm text-muted">등록된 업데이트가 없습니다.</li>
            @endforelse
        </ul>
    </section>

    <form method="post" action="{{ route('admin.projects.updates.store', $project) }}" class="pj-panel flex flex-col gap-6 self-start">
        @csrf
        <h2 class="text-[15px] font-medium text-white">업데이트 추가</h2>
        <div>
            <span class="pj-label">단계</span>
            <x-admin.select name="step_no">
                @foreach (ProjectStep::cases() as $step)
                    <option value="{{ $step->value }}" @selected((int) old('step_no', $project->current_step->value) === $step->value)>{{ sprintf('%02d', $step->value) }} {{ $step->label() }}</option>
                @endforeach
            </x-admin.select>
        </div>
        <div>
            <label class="pj-label" for="update-title">제목<span class="pj-req">*</span></label>
            <input id="update-title" type="text" name="title" value="{{ old('title') }}" required maxlength="255" class="pj-input">
        </div>
        <div>
            <label class="pj-label mb-2" for="update-body">내용</label>
            <textarea id="update-body" name="body" rows="5" maxlength="5000" class="pj-textarea">{{ old('body') }}</textarea>
        </div>
        <button type="submit" class="pj-btn pj-btn-primary self-end">추가</button>
    </form>
</div>
