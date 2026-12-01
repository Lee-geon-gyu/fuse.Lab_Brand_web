<x-mail::message>
# 이메일 인증 코드

회원가입 화면에 아래 6자리 코드를 입력해 주세요. 코드는 {{ $minutes }}분 동안만 쓸 수 있습니다.

<x-mail::panel>
**{{ $code }}**
</x-mail::panel>

요청하지 않으셨다면 이 메일은 무시하셔도 됩니다.

fuse.lab
</x-mail::message>
