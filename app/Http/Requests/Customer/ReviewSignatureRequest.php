<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

/** STEP 01 동의 및 서명: 서명 패드가 만든 PNG data URL */
class ReviewSignatureRequest extends FormRequest
{
    private const PREFIX = 'data:image/png;base64,';

    /** PNG 파일 앞 8바이트 */
    private const PNG_MAGIC = "\x89PNG\r\n\x1a\n";

    public function authorize(): bool
    {
        abort_unless($this->user()->can('respond', $this->route('project')), 404);

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'signature' => ['required', 'string', 'max:2000000', function (string $attribute, mixed $value, \Closure $fail) {
                if ($this->decode((string) $value) === null) {
                    $fail('서명 이미지를 읽지 못했습니다. 다시 서명해 주세요.');
                }
            }],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['signature.required' => '서명을 입력해 주세요.'];
    }

    /** 검증을 통과한 서명 PNG 바이너리 */
    public function png(): string
    {
        return $this->decode((string) $this->input('signature')) ?? '';
    }

    private function decode(string $dataUrl): ?string
    {
        if (! str_starts_with($dataUrl, self::PREFIX)) {
            return null;
        }

        $binary = base64_decode(substr($dataUrl, strlen(self::PREFIX)), true);

        return $binary !== false && str_starts_with($binary, self::PNG_MAGIC) ? $binary : null;
    }
}
