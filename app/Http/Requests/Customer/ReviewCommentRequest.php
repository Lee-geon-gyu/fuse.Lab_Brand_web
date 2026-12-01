<?php

namespace App\Http\Requests\Customer;

use App\Enums\ReviewKind;
use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 화면 리뷰 핀·문서 의견 작성(POST)과 수정(PATCH, 내용만) */
class ReviewCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // 남의 프로젝트는 존재 자체를 숨김
        abort_unless($this->user()->can('respond', $this->route('project')), 404);

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = ['body' => ['required', 'string', 'max:2000']];

        if (! $this->isMethod('POST')) {
            return $rules;
        }

        /** @var Review $review */
        $review = $this->route('review');
        $rules['review_page_id'] = ['required', 'integer', Rule::exists('review_pages', 'id')->where('review_id', $review->id)];

        if ($review->kind === ReviewKind::Design) {
            $rules['pos_x'] = ['required', 'numeric', 'between:0,100'];
            $rules['pos_y'] = ['required', 'numeric', 'between:0,100'];
        } else {
            $rules['anchor'] = ['nullable', 'string', 'regex:/^\d{1,4}$/'];
            $rules['quote'] = ['nullable', 'string', 'max:500'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'body.required' => '의견 내용을 입력해 주세요.',
            'body.max' => '의견은 2,000자까지 남길 수 있습니다.',
            'pos_x.required' => '의견을 남길 위치를 선택해 주세요.',
            'pos_y.required' => '의견을 남길 위치를 선택해 주세요.',
        ];
    }
}
