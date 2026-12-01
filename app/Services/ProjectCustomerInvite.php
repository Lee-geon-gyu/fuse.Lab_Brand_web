<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Password;

/** 프로젝트 고객 지정: 이메일로 기존 고객을 찾고, 없으면 고객 계정을 만들어 초대 메일(비밀번호 설정 링크)을 보냄 */
class ProjectCustomerInvite
{
    /**
     * 이메일의 고객 계정을 돌려줌. 새로 만들었으면 두 번째 값이 true (초대 메일은 호출 쪽이 트랜잭션 뒤에 invite 로 발송)
     *
     * @return array{0: User, 1: bool}
     */
    public function resolve(string $email, ?string $name, ?string $company): array
    {
        $existing = User::query()->where('email', $email)->first();

        if ($existing) {
            return [$existing, false];
        }

        $customer = User::query()->create([
            'name' => $name,
            'email' => $email,
            'company' => $company,
            'role' => UserRole::Customer,
            'status' => UserStatus::Active,
        ]);

        return [$customer, true];
    }

    /** 비밀번호 설정 링크를 담은 초대 메일 발송 */
    public function invite(User $customer): void
    {
        Password::sendResetLink(['email' => $customer->email]);
    }
}
