<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ReviewSignatureRequest;
use App\Models\Project;
use App\Models\Review;
use App\Services\Reviews\ReviewDecisionService;
use Illuminate\Http\JsonResponse;

/** STEP 01 동의 및 서명 */
class ReviewSignatureController extends Controller
{
    public function store(ReviewSignatureRequest $request, Project $project, Review $review, ReviewDecisionService $decisions): JsonResponse
    {
        $decisions->sign($review, $request->user(), $request->png());

        return response()->json(['status' => $review->status->value, 'message' => '동의 및 서명을 마쳤습니다.']);
    }
}
