{{-- 유지보수 요청 탭 --}}
@use('App\Enums\RequestStatus')
@php
    $typeLabels = ['design' => '디자인 수정', 'bug' => '오류 수정', 'content' => '내용 변경', 'etc' => '기타'];
    // 고객이 적은 주소: http(s) 만 링크, 스킴이 없으면 https 를 붙이고 그 외는 글자만
    $href = function (?string $url): ?string {
        $url = trim((string) $url);
        if (! preg_match('~^https?://~i', $url)) {
            if (preg_match('~^[a-z][a-z0-9+.\-]*:(?!\d+([/?#]|$))~i', $url)) {
                return null;
            }
            $url = 'https://'.ltrim($url, '/');
        }

        return preg_match('~^https?://[^\s/?#]+\.[^\s/?#]+([/?#]|$)|^https?://localhost([:/?#]|$)~iu', $url) ? $url : null;
    };
@endphp

<section>
    <h2 class="pj-section-title">Maintenance<em>After launch.</em></h2>

    <ul class="mt-6 border-t border-line">
        @forelse ($requests as $request)
            <li class="flex flex-col gap-4 border-b border-line py-5 lg:flex-row lg:items-start lg:justify-between lg:gap-10">
                <div class="min-w-0">
                    <p class="font-mono text-[11px] text-muted">{{ $request->created_at->format('Y.m.d H:i') }}</p>
                    <p class="mt-2 text-[15px] font-medium text-white">{{ $request->title }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        @foreach ((array) $request->types as $type)
                            <span class="pj-chip">{{ $typeLabels[$type] ?? $type }}</span>
                        @endforeach
                    </div>
                    <p class="mt-3 text-[13px] break-all text-sub">
                        @if ($link = $href($request->page_url))
                            <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="hover:text-white">{{ $request->page_url }} ↗</a>
                        @else
                            {{ $request->page_url }}
                        @endif
                    </p>
                    <p class="mt-2 text-sm leading-7 whitespace-pre-line text-sub">{{ $request->body }}</p>
                    @if ($request->attachments->isNotEmpty())
                        <ul class="mt-3 flex flex-wrap gap-x-5 gap-y-2">
                            @foreach ($request->attachments as $attachment)
                                <li>
                                    <a href="{{ route('admin.projects.maintenance.attachments.show', [$project, $request, $attachment]) }}" target="_blank" rel="noopener" class="pj-link" title="{{ $attachment->original_name }}">
                                        <span class="font-mono text-[11px] text-muted">첨부</span> {{ Str::limit($attachment->original_name, 28) }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <form method="post" action="{{ route('admin.projects.maintenance.update', [$project, $request]) }}" class="flex shrink-0 items-center gap-4">
                    @csrf
                    @method('put')
                    <x-admin.select name="status">
                        @foreach (RequestStatus::cases() as $case)
                            <option value="{{ $case->value }}" @selected($request->status === $case)>{{ $case->label() }}</option>
                        @endforeach
                    </x-admin.select>
                    <button type="submit" class="pj-btn pj-btn-ghost pj-btn-sm">저장</button>
                </form>
            </li>
        @empty
            <li class="border-b border-line py-12 text-center text-sm text-muted">접수된 유지보수 요청이 없습니다.</li>
        @endforelse
    </ul>
</section>
