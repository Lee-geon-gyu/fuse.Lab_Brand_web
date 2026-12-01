{{-- 단계 탭: 7개 단계 상태·일정, 현재 단계, 진행률 --}}
@php
    use App\Enums\StepStatus;
    $statuses = $project->steps->mapWithKeys(fn ($step) => [$step->step_no->value => old("steps.{$step->step_no->value}.status", $step->status->value)]);
    $date = fn ($step, string $col) => old("steps.{$step->step_no->value}.{$col}", $step->{$col}?->format('Y-m-d'));
@endphp

<form method="post" action="{{ route('admin.projects.steps.update', $project) }}" class="flex flex-col gap-8"
    x-data="projectSteps({{ Js::from(['current' => (int) old('current_step', $project->current_step->value), 'statuses' => $statuses]) }})">
    @csrf
    @method('put')

    <div class="overflow-x-auto">
        <table class="pj-table min-w-[900px]">
            <thead>
                <tr>
                    <th scope="col" class="w-[72px]">현재</th>
                    <th scope="col">단계</th>
                    <th scope="col" class="w-[150px]">상태</th>
                    <th scope="col" class="w-[160px]">시작일</th>
                    <th scope="col" class="w-[160px]">종료일</th>
                    <th scope="col" class="w-[160px]">완료일</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($project->steps as $step)
                    @php $no = $step->step_no->value; @endphp
                    <tr>
                        <td>
                            <input type="radio" name="current_step" value="{{ $no }}" x-model.number="current" @change="syncFromCurrent()" class="pj-step-radio" aria-label="{{ $step->step_no->label() }}을(를) 현재 단계로">
                        </td>
                        <td class="max-w-0 truncate" title="{{ $step->step_no->label() }}">
                            <span class="mr-2 font-mono text-[11px] text-muted">{{ sprintf('%02d', $no) }}</span>{{ $step->step_no->label() }}
                        </td>
                        <td>
                            <x-admin.select :name="'steps['.$no.'][status]'" x-model="statuses[{{ $no }}]">
                                @foreach (StepStatus::cases() as $case)
                                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                                @endforeach
                            </x-admin.select>
                        </td>
                        <td><input type="date" name="steps[{{ $no }}][starts_on]" value="{{ $date($step, 'starts_on') }}" class="pj-input !py-1.5 text-[13px]" aria-label="{{ $step->step_no->label() }} 시작일"></td>
                        <td><input type="date" name="steps[{{ $no }}][ends_on]" value="{{ $date($step, 'ends_on') }}" class="pj-input !py-1.5 text-[13px]" aria-label="{{ $step->step_no->label() }} 종료일"></td>
                        <td><input type="date" name="steps[{{ $no }}][completed_on]" value="{{ $date($step, 'completed_on') }}" class="pj-input !py-1.5 text-[13px]" aria-label="{{ $step->step_no->label() }} 완료일"></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-end justify-between gap-6 border-t border-line pt-6">
        <div class="w-48">
            <label class="pj-label" for="progress">진행률 (%)</label>
            <input id="progress" type="number" name="progress" min="0" max="100" value="{{ old('progress', $project->progress) }}" class="pj-input font-mono">
            <span class="pj-hint">고객 마이페이지의 진행률 표시에 쓰입니다.</span>
        </div>
        <button type="submit" class="pj-btn pj-btn-primary">단계 저장</button>
    </div>
</form>
