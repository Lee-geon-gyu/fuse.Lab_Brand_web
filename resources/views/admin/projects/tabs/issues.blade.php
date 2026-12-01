{{-- 오류 신고 탭 --}}
@use('App\Enums\RequestStatus')

<section>
    <h2 class="pj-section-title">Issues<em>Reported by the client.</em></h2>

    <ul class="mt-6 border-t border-line">
        @forelse ($issues as $issue)
            <li class="flex flex-col gap-4 border-b border-line py-5 lg:flex-row lg:items-start lg:justify-between lg:gap-10">
                <div class="min-w-0">
                    <p class="font-mono text-[11px] text-muted">
                        {{ $issue->created_at->format('Y.m.d H:i') }}@if ($issue->device) · {{ $issue->device }}@endif @if ($issue->page) · {{ $issue->page }}@endif
                    </p>
                    <p class="mt-2 text-[15px] font-medium text-white">{{ $issue->title }}</p>
                    @if ($issue->body)
                        <p class="mt-2 text-sm leading-7 whitespace-pre-line text-sub">{{ $issue->body }}</p>
                    @endif
                </div>
                <form method="post" action="{{ route('admin.projects.issues.update', [$project, $issue]) }}" class="flex shrink-0 items-center gap-4">
                    @csrf
                    @method('put')
                    <x-admin.select name="status">
                        @foreach (RequestStatus::cases() as $case)
                            <option value="{{ $case->value }}" @selected($issue->status === $case)>{{ $case->label() }}</option>
                        @endforeach
                    </x-admin.select>
                    <button type="submit" class="pj-btn pj-btn-ghost pj-btn-sm">저장</button>
                </form>
            </li>
        @empty
            <li class="border-b border-line py-12 text-center text-sm text-muted">접수된 오류 신고가 없습니다.</li>
        @endforelse
    </ul>
</section>
