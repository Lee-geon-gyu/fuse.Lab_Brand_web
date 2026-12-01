<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * 고객은 자기 프로젝트만, 관리자는 모든 프로젝트
 * 고객 포털 컨트롤러는 $this->authorize('view', $project) 대신 Gate 실패 시 404 를 쓰도록 denyAsNotFound 사용
 */
class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return $user->isAdmin() || $project->customer_id === $user->id;
    }

    /** 고객의 확인·의견·요청 작성 */
    public function respond(User $user, Project $project): bool
    {
        return ! $user->isAdmin() && $user->isActive() && $project->customer_id === $user->id;
    }
}
