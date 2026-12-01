{{-- 관리자 알림 메일: 새 견적문의 --}}
<!doctype html>
<html lang="ko">
<body style="margin:0;padding:24px;background:#f4f4f5;font-family:'Apple SD Gothic Neo','Malgun Gothic',sans-serif;color:#18181b;">
    <div style="max-width:560px;margin:0 auto;background:#fff;border-radius:12px;padding:28px;">
        <p style="margin:0 0 4px;font-size:12px;letter-spacing:.08em;color:#71717a;">NEW INQUIRY</p>
        <h1 style="margin:0 0 20px;font-size:20px;">{{ $inquiry->name }} 님의 견적문의</h1>

        <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;font-size:14px;line-height:1.6;">
            @foreach ([
                '이메일' => $inquiry->email,
                '연락처' => $inquiry->phone,
                '회사' => $inquiry->company,
                '예산' => $inquiry->budget,
                '일정' => $inquiry->schedule,
                '분류' => $inquiry->category,
            ] as $label => $value)
                @if (filled($value))
                    <tr>
                        <td style="width:80px;padding:4px 0;color:#71717a;vertical-align:top;">{{ $label }}</td>
                        <td style="padding:4px 0;">{{ $value }}</td>
                    </tr>
                @endif
            @endforeach
        </table>

        <p style="margin:20px 0 6px;font-size:12px;color:#71717a;">프로젝트 내용</p>
        <p style="margin:0;font-size:14px;line-height:1.7;white-space:pre-wrap;">{{ $inquiry->message }}</p>

        <p style="margin:24px 0 0;">
            <a href="{{ route('admin.inquiries.index') }}" style="display:inline-block;padding:10px 18px;border-radius:8px;background:#18181b;color:#fff;font-size:14px;text-decoration:none;">관리자에서 보기</a>
        </p>
    </div>
</body>
</html>
