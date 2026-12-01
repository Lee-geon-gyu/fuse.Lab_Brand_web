<!doctype html>
<html lang="ko">
<body style="margin:0;padding:24px;background:#f5f5f5;font-family:'Noto Sans KR',Arial,sans-serif;color:#111;">
    <div style="max-width:520px;margin:0 auto;background:#fff;padding:32px;">
        <p style="margin:0 0 24px;font-size:20px;font-weight:600;">fuse.lab</p>
        <p style="margin:0 0 8px;font-size:15px;">{{ $review->project->customer->name }} 님, 안녕하세요.</p>
        <p style="margin:0 0 24px;font-size:15px;line-height:1.7;">
            <strong>{{ $review->project->title }}</strong> 프로젝트의 <strong>{{ $review->kind->label() }}</strong> 요청이 도착했습니다.
        </p>
        <table style="width:100%;margin:0 0 24px;border-collapse:collapse;font-size:14px;">
            <tr><td style="padding:8px 0;color:#666;width:90px;">단계</td><td>{{ $review->step_no->label() }}</td></tr>
            <tr><td style="padding:8px 0;color:#666;">제목</td><td>{{ $review->title }} ({{ $review->version }})</td></tr>
            @if ($review->due_on)
                <tr><td style="padding:8px 0;color:#666;">확인 기한</td><td>{{ $review->due_on->format('Y.m.d') }}</td></tr>
            @endif
        </table>
        <p style="margin:0 0 32px;">
            <a href="{{ $portalUrl }}" style="display:inline-block;background:#8b5cff;color:#fff;padding:12px 28px;border-radius:8px;text-decoration:none;font-size:14px;">프로젝트 확인하기</a>
        </p>
        <p style="margin:0;font-size:12px;color:#888;">알림 메일 수신은 마이페이지에서 끌 수 있습니다.</p>
    </div>
</body>
</html>
