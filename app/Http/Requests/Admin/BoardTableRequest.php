<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 표 게시판 저장. 화면이 표 전체를 JSON 문자열(table)로 보냄
 * {"columns":[{"key","label"}], "rows":[{"id":?, "cells":{키:값}}]}
 */
class BoardTableRequest extends FormRequest
{
    public const MAX_COLUMNS = 12;

    public const MAX_ROWS = 500;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $decoded = json_decode((string) $this->input('table'), true);
        $this->merge(['table' => is_array($decoded) ? $decoded : null]);
    }

    public function rules(): array
    {
        return [
            'table' => ['required', 'array'],
            'table.columns' => ['required', 'array', 'min:1', 'max:'.self::MAX_COLUMNS],
            'table.columns.*.key' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_-]+$/', 'distinct'],
            'table.columns.*.label' => ['required', 'string', 'max:100'],
            'table.rows' => ['present', 'array', 'max:'.self::MAX_ROWS],
            'table.rows.*.id' => ['nullable', 'integer'],
            'table.rows.*.cells' => ['nullable', 'array'],
            'table.rows.*.cells.*' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'table.required' => '표 데이터를 읽지 못했습니다. 다시 시도해 주세요.',
            'table.columns.required' => '열을 하나 이상 두어야 합니다.',
            'table.columns.min' => '열을 하나 이상 두어야 합니다.',
            'table.columns.max' => '열은 '.self::MAX_COLUMNS.'개까지 둘 수 있습니다.',
            'table.columns.*.label.required' => '열 이름은 비울 수 없습니다.',
            'table.columns.*.label.max' => '열 이름은 100자 이하로 입력해 주세요.',
            'table.columns.*.key.*' => '열 정보가 올바르지 않습니다.',
            'table.rows.max' => '행은 '.self::MAX_ROWS.'개까지 둘 수 있습니다.',
            'table.rows.*.cells.*.max' => '칸은 1,000자 이하로 입력해 주세요.',
        ];
    }
}
