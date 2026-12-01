<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 결제 내역 추가·수정 (수정 시에는 상태·결제일만 보내도 됨) */
class ProjectPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('amount')) {
            $this->merge(['amount' => preg_replace('/\D/', '', (string) $this->input('amount')) ?: null]);
        }
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'label' => [$required, 'string', 'max:255'],
            'amount' => [$required, 'integer', 'min:0', 'max:9999999999999'],
            'due_note' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(PaymentStatus::class)],
            'paid_on' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return ['label' => '항목명', 'amount' => '금액', 'due_note' => '결제 시점 메모', 'status' => '상태', 'paid_on' => '결제일'];
    }
}
