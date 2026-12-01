<!doctype html>
<html lang="ko">
<body style="margin:0;padding:24px;background:#f5f5f5;font-family:'Noto Sans KR',Arial,sans-serif;color:#111;">
    <div style="max-width:560px;margin:0 auto;background:#fff;padding:32px;">
        <p style="margin:0 0 24px;font-size:20px;font-weight:600;">fuse.lab</p>
        <p style="margin:0 0 24px;font-size:15px;line-height:1.7;">{{ $headline }}</p>
        <table style="width:100%;margin:0 0 24px;border-collapse:collapse;font-size:14px;">
            @foreach ($rows as $label => $value)
                <tr><td style="padding:8px 0;color:#666;width:90px;vertical-align:top;">{{ $label }}</td><td>{{ $value }}</td></tr>
            @endforeach
        </table>
        @foreach ($notes as $note)
            <p style="margin:0 0 12px;padding:12px 16px;background:#f5f2ff;border-left:3px solid #8b5cff;font-size:14px;line-height:1.7;white-space:pre-line;">{{ $note }}</p>
        @endforeach
        <p style="margin:24px 0 0;">
            <a href="{{ $url }}" style="display:inline-block;background:#8b5cff;color:#fff;padding:12px 28px;border-radius:8px;text-decoration:none;font-size:14px;">관리자 화면에서 보기</a>
        </p>
    </div>
</body>
</html>
