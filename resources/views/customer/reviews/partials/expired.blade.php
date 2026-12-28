{{-- 로그인·보안 확인이 끝난 경우의 안내. 이 화면을 다시 열면 필요할 때 로그인한 뒤 돌아옴 --}}
<div x-show="expired" x-cloak role="alert" class="fixed inset-x-4 top-4 z-[60] mx-auto max-w-[480px] rounded-xl border border-danger bg-surface-2 px-5 py-4 text-sm leading-[1.6]">
    <p>로그인이 끝났거나 화면을 오래 열어 두었습니다. 작성 중인 내용은 복사해 두세요.</p>
    <a href="{{ url()->current() }}" :href="returnUrl" class="font-semibold underline underline-offset-2">로그인하고 이 화면으로 돌아오기</a>
</div>
