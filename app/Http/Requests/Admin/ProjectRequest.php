<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 프로젝트 생성·수정 */
class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_email' => mb_strtolower(trim((string) $this->input('customer_email'))),
            // "1,200,000" 처럼 입력해도 숫자로
            'estimate_amount' => preg_replace('/\D/', '', (string) $this->input('estimate_amount')) ?: null,
        ]);
    }

    public function rules(): array
    {
        $isNewCustomer = ! User::query()->where('email', $this->input('customer_email'))->exists();

        return [
            'customer_email' => ['required', 'email:filter', 'max:255'],
            'customer_name' => [Rule::requiredIf($isNewCustomer), 'nullable', 'string', 'max:100'],
            'customer_company' => ['nullable', 'string', 'max:255'],
            'manager_id' => ['nullable', Rule::exists('users', 'id')->where('role', UserRole::Admin->value)],
            'title' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'kickoff_on' => ['nullable', 'date'],
            'opens_on' => ['nullable', 'date', 'after_or_equal:kickoff_on'],
            'estimate_amount' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
            'estimate_note' => ['nullable', 'string', 'max:255'],
            'staging_url' => ['nullable', 'url', 'max:255'],
            'site_url' => ['nullable', 'url', 'max:255'],
            'maintenance_starts_on' => ['nullable', 'date'],
            'maintenance_ends_on' => ['nullable', 'date', 'after_or_equal:maintenance_starts_on'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $owner = User::query()->where('email', $this->input('customer_email'))->first();

                if ($owner?->isAdmin()) {
                    $validator->errors()->add('customer_email', '관리자 계정은 고객으로 지정할 수 없습니다.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => '새 고객의 이름을 입력해 주세요.',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_email' => '고객 이메일',
            'customer_name' => '고객 이름',
            'manager_id' => '담당자',
            'title' => '프로젝트명',
            'status' => '상태',
            'kickoff_on' => '킥오프일',
            'opens_on' => '오픈일',
            'estimate_amount' => '견적 금액',
            'estimate_note' => '견적 메모',
            'staging_url' => '스테이징 주소',
            'site_url' => '사이트 주소',
            'maintenance_starts_on' => '유지보수 시작일',
            'maintenance_ends_on' => '유지보수 종료일',
        ];
    }
}
