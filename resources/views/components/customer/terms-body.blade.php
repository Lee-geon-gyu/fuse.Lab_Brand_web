{{-- 약관 본문 (회원가입 약관 창 · 문의 동의 창 · /privacy · /terms 공용). type: terms · privacy · marketing --}}
@props(['type'])
@if ($type === 'terms')
    <p {{ $attributes->class('text-sm leading-[1.8] text-sub') }}>{{ slot('register.terms.service', 'fuse.lab 고객 포털(이하 포털)은 의뢰하신 프로젝트의 진행 단계, 확인 요청, 산출물을 안내하는 서비스입니다.
회원은 본인의 계정 정보를 직접 관리하며, 타인에게 계정을 양도하거나 공유할 수 없습니다.
포털에서 승인하거나 서명한 내용은 프로젝트 진행의 근거로 쓰이므로, 내용을 충분히 확인한 뒤 응답해 주세요.
회원이 약관을 위반하거나 서비스 운영을 방해하는 경우 이용이 제한될 수 있습니다.', 'multiline') }}</p>
@elseif ($type === 'privacy')
    <p {{ $attributes->class('text-sm leading-[1.8] text-sub') }}>{{ slot('register.terms.privacy', '수집 항목: 이름, 이메일, 연락처, 회사명(선택)
이용 목적: 회원 식별, 프로젝트 진행 안내, 확인 요청·산출물 전달, 문의 응대
보유 기간: 회원 탈퇴 시까지 (관계 법령에 따라 보존이 필요한 정보는 해당 기간 동안 보관)
동의를 거부할 수 있으나, 필수 항목에 동의하지 않으면 가입할 수 없습니다.', 'multiline') }}</p>
@else
    <p {{ $attributes->class('text-sm leading-[1.8] text-sub') }}>{{ slot('register.terms.marketing', 'fuse.lab 의 새 소식, 프로젝트 사례, 이벤트 안내를 이메일로 받아봅니다.
동의하지 않아도 서비스를 이용할 수 있으며, 계정 설정에서 언제든 철회할 수 있습니다.', 'multiline') }}</p>
@endif
