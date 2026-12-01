<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * 기본 관리자 계정. 비밀번호는 ADMIN_PASSWORD 환경변수(없으면 로컬 기본값)
 * 운영에서는 첫 로그인 뒤 바로 비밀번호를 바꿀 것
 */
class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@fuselab.example'],
            [
                'name' => '관리자',
                'password' => env('ADMIN_PASSWORD', 'password'),
                'role' => UserRole::Admin,
                'status' => UserStatus::Active,
                'login_id' => 'admin',
            ],
        );

        // 이미 있던 기본 관리자에게도 로그인 ID 를 채움
        if ($admin->login_id === null && ! User::query()->where('login_id', 'admin')->exists()) {
            $admin->update(['login_id' => 'admin']);
        }
    }
}
