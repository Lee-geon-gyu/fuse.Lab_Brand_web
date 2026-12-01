{{--
    이미지 한 칸: 미리보기 + 변경(파일 선택) + 이미지 삭제. 폼은 multipart 여야 함
    $field 파일 입력 이름, $removeField 삭제 플래그 이름, $url 현재 이미지, $name 표시 파일명, $preview 미리보기 상자 클래스
--}}
<div x-data="imageSlot({ url: {{ \Illuminate\Support\Js::from($url) }}, name: {{ \Illuminate\Support\Js::from($name) }} })" class="flex min-w-0 flex-col gap-2.5">
    <div class="{{ $preview }} relative overflow-hidden rounded-lg border border-line bg-surface-2">
        <img x-show="url" x-cloak :src="url" alt="" class="absolute inset-0 size-full object-cover">
        <p x-show="!url" class="absolute inset-0 flex items-center justify-center text-xs text-muted">이미지 없음</p>
    </div>
    <div class="flex items-start justify-between gap-3">
        <p class="min-w-0 truncate font-mono text-xs text-sub" x-text="name || ''" :title="name"></p>
        <div class="flex shrink-0 gap-4 text-[13px]">
            <label class="cursor-pointer text-white hover:underline">
                <span x-text="url ? '변경' : '업로드'"></span>
                <input type="file" name="{{ $field }}" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" x-ref="file" x-on:change="pick($event)">
            </label>
            <button type="button" class="text-danger hover:underline" x-show="url" x-cloak x-on:click="remove()">이미지 삭제</button>
        </div>
    </div>
    <input type="hidden" name="{{ $removeField }}" :value="removed ? 1 : 0">
    @error($field)
        <p class="ac-error">{{ $message }}</p>
    @enderror
</div>
