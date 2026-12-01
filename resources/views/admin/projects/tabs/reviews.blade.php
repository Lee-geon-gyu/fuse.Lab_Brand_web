{{-- 확인 요청 탭: 고객 응답 대기·결과 한눈에 --}}
@use('App\Enums\ReviewStatus')

<section>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h2 class="pj-section-title">Reviews<em>Waiting on the client.</em></h2>
        <a href="{{ route('admin.projects.reviews.create', $project) }}" class="pj-btn pj-btn-primary">새 확인 요청</a>
    </div>

    <div class="mt-6 overflow-x-auto">
        <table class="pj-table min-w-[860px]">
            <thead>
                <tr>
                    <th scope="col" class="w-[110px]">종류</th>
                    <th scope="col">제목</th>
                    <th scope="col" class="w-[170px]">단계</th>
                    <th scope="col" class="w-[60px]">버전</th>
                    <th scope="col" class="w-[96px]">기한</th>
                    <th scope="col" class="w-[110px] text-center">미처리 의견</th>
                    <th scope="col" class="w-[110px]">결과</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reviews as $review)
                    <tr class="relative">
                        <td><span class="pj-chip">{{ $review->kind->label() }}</span></td>
                        <td class="max-w-0">
                            <a href="{{ route('admin.projects.reviews.edit', [$project, $review]) }}" class="block truncate font-medium after:absolute after:inset-0" title="{{ $review->title }}">{{ $review->title }}</a>
                        </td>
                        <td class="max-w-0 truncate text-sub">{{ sprintf('%02d', $review->step_no->value) }} {{ $review->step_no->label() }}</td>
                        <td class="font-mono text-[11px] text-sub">{{ $review->version }}</td>
                        <td class="font-mono text-[12px] whitespace-nowrap text-sub">{{ $review->due_on?->format('y.m.d') ?? '—' }}</td>
                        <td class="text-center font-mono text-xs {{ $review->open_comments_count ? 'text-accent' : 'text-muted' }}">{{ $review->open_comments_count }}</td>
                        <td>
                            <x-admin.status :tone="match ($review->status) { ReviewStatus::Pending => 'white', ReviewStatus::ChangesRequested => 'danger', default => 'muted' }">{{ $review->status->label() }}</x-admin.status>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-12 text-center text-sm text-muted">아직 확인 요청이 없습니다.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
