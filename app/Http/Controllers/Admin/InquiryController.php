<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InquiryUpdateRequest;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/** 견적문의 관리: 상태 탭 · 검색 · 목록 + 오른쪽 상세 패널(상태·메모 저장, 삭제) */
class InquiryController extends Controller
{
    private const PER_PAGE = 8;

    /** 목록·상세에서 이어서 들고 다니는 쿼리 문자열 항목 */
    private const KEEP = ['status', 'q', 'page'];

    public function index(Request $request): View
    {
        return $this->render($request, null);
    }

    public function show(Request $request, Inquiry $inquiry): View
    {
        return $this->render($request, $inquiry);
    }

    public function update(InquiryUpdateRequest $request, Inquiry $inquiry): RedirectResponse
    {
        $inquiry->forceFill([
            'status' => $request->enum('status', InquiryStatus::class),
            'admin_memo' => $request->input('admin_memo'),
            'handled_by' => $request->user()->id,
        ])->save();

        return redirect()->route('admin.inquiries.show', ['inquiry' => $inquiry] + $this->filters($request))
            ->withFragment('inquiry-detail')
            ->with('status', '견적문의를 저장했습니다.');
    }

    public function destroy(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $inquiry->delete();

        return redirect()->route('admin.inquiries.index', Arr::except($this->filters($request), 'page'))
            ->with('status', "{$inquiry->name} 님의 문의를 삭제했습니다.");
    }

    private function render(Request $request, ?Inquiry $selected): View
    {
        $filters = $this->filters($request);
        $status = InquiryStatus::tryFrom($filters['status'] ?? '');
        $term = trim($filters['q'] ?? '');

        $inquiries = Inquiry::query()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.addcslashes($term, '\\%_').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)
                    ->orWhere('company', 'like', $like)
                    ->orWhere('message', 'like', $like));
            })
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $counts = Inquiry::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.inquiries.index', [
            'inquiries' => $inquiries,
            'selected' => $selected?->load('handler'),
            'maskedIp' => $selected ? $this->maskIp($selected->ip_address) : null,
            'activeStatus' => $status,
            'term' => $term,
            'counts' => $counts,
            'total' => $counts->sum(),
            // 탭·행·닫기 링크가 이어 가는 조건
            'filters' => $filters,
        ]);
    }

    /**
     * 주소줄의 조건(status·q·page). 폼 본문의 status(저장할 상태)와 섞이지 않도록 쿼리 문자열에서만 읽음
     *
     * @return array<string, string>
     */
    private function filters(Request $request): array
    {
        return array_filter(
            Arr::only($request->query(), self::KEEP),
            fn ($value) => is_string($value) && $value !== '',
        );
    }

    /** 접수 IP 마스킹: 211.234.***.12 */
    private function maskIp(?string $ip): string
    {
        if (! $ip) {
            return '—';
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            $parts[2] = '***';

            return implode('.', $parts);
        }

        $groups = explode(':', $ip);

        return implode(':', array_slice($groups, 0, 2)).':****:****';
    }
}
