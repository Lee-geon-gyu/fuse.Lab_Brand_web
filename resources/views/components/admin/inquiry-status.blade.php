{{-- 견적문의 상태 표시: 상태값 → Status 컴포넌트 tone (접수 accent · 검토/답변 대기 white · 완료 muted · 반려 danger) --}}
@props(['status'])
<x-admin.status :tone="match ($status) {
    \App\Enums\InquiryStatus::Received => 'accent',
    \App\Enums\InquiryStatus::Reviewing, \App\Enums\InquiryStatus::Waiting => 'white',
    \App\Enums\InquiryStatus::Done => 'muted',
    \App\Enums\InquiryStatus::Rejected => 'danger',
}" {{ $attributes }}>{{ $status->label() }}</x-admin.status>
