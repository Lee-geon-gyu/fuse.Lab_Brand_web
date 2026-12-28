{{-- 산출물 탭: 업로드 파일(비공개 local 디스크) 또는 외부 링크 --}}
@use('App\Enums\ProjectStep')

<div class="grid grid-cols-1 gap-x-14 gap-y-10 lg:grid-cols-[minmax(0,1fr)_380px]">
    <section class="min-w-0">
        <h2 class="pj-section-title">Files<em>Deliverables.</em></h2>
        <div class="relative mt-6 overflow-x-auto">
            <table class="pj-table pj-table-stack md:min-w-[640px]">
                <thead>
                    <tr>
                        <th scope="col">제목</th>
                        <th scope="col" class="w-[84px]">형식</th>
                        <th scope="col" class="w-[150px]">단계</th>
                        <th scope="col" class="w-[84px]">크기</th>
                        <th scope="col" class="w-[96px]">등록일</th>
                        <th scope="col" class="w-[120px]"><span class="sr-only">관리</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($files as $file)
                        <tr>
                            <td class="max-w-0 truncate" title="{{ $file->title }}" data-label="제목">{{ $file->title }}</td>
                            <td class="font-mono text-[11px] text-sub" data-label="형식">{{ $file->kind ?? '—' }}</td>
                            <td class="max-w-0 truncate text-sub" data-label="단계">{{ $file->step_no ? sprintf('%02d', $file->step_no->value).' '.$file->step_no->label() : '—' }}</td>
                            <td class="font-mono text-[11px] text-muted" data-label="크기">{{ $file->path ? Number::fileSize($file->size) : '링크' }}</td>
                            <td class="font-mono text-[11px] whitespace-nowrap text-muted" data-label="등록일">{{ $file->created_at->format('y.m.d') }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-4 whitespace-nowrap">
                                    <a href="{{ route('admin.projects.files.download', [$project, $file]) }}" @if (! $file->path) target="_blank" rel="noopener" @endif class="pj-link">{{ $file->path ? '받기' : '열기 ↗' }}</a>
                                    <form method="post" action="{{ route('admin.projects.files.destroy', [$project, $file]) }}" onsubmit="return confirm('산출물을 삭제할까요?')">
                                        @csrf
                                        @method('delete')
                                        <button type="submit" class="pj-link-danger">삭제</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12 text-center text-sm text-muted">등록된 산출물이 없습니다.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <form method="post" action="{{ route('admin.projects.files.store', $project) }}" enctype="multipart/form-data" class="pj-panel flex flex-col gap-6 self-start" x-data="projectFileForm()">
        @csrf
        <h2 class="text-[15px] font-medium text-white">산출물 추가</h2>
        <div>
            <label class="pj-label" for="file-title">제목<span class="pj-req">*</span></label>
            <input id="file-title" type="text" name="title" value="{{ old('title') }}" required maxlength="255" class="pj-input">
        </div>
        <div class="flex flex-col gap-6">
            <div>
                <span class="pj-label">단계</span>
                <x-admin.select name="step_no">
                    <option value="">선택 안 함</option>
                    @foreach (ProjectStep::cases() as $step)
                        <option value="{{ $step->value }}" @selected((string) old('step_no') === (string) $step->value)>{{ sprintf('%02d', $step->value) }} {{ $step->label() }}</option>
                    @endforeach
                </x-admin.select>
            </div>
            <div>
                <label class="pj-label" for="file-kind">형식</label>
                <input id="file-kind" type="text" name="kind" value="{{ old('kind') }}" maxlength="20" placeholder="Figma, PDF …" class="pj-input">
            </div>
        </div>
        <div class="flex gap-6 text-sm">
            <label class="flex items-center gap-2"><input type="radio" value="file" x-model="mode" class="pj-step-radio"> 파일 업로드</label>
            <label class="flex items-center gap-2"><input type="radio" value="url" x-model="mode" class="pj-step-radio"> 외부 링크</label>
        </div>
        <div x-show="mode === 'file'">
            <input type="file" name="file" :disabled="mode !== 'file'" class="block w-full text-sm text-sub file:mr-4 file:cursor-pointer file:rounded-lg file:border file:border-line-strong file:bg-transparent file:px-4 file:py-2 file:text-[13px] file:text-white">
            <span class="pj-hint">50MB 이하. 고객만 내려받을 수 있는 비공개 저장소에 보관됩니다.</span>
        </div>
        <div x-show="mode === 'url'" x-cloak>
            <input type="url" name="url" :disabled="mode !== 'url'" value="{{ old('url') }}" maxlength="255" placeholder="https://www.figma.com/…" class="pj-input">
        </div>
        <button type="submit" class="pj-btn pj-btn-primary self-end">추가</button>
    </form>
</div>
