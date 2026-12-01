<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * 로컬 개발용 시안 데이터. 운영 DB 에는 AccountSeeder 만 필요에 따라 실행
 * (php artisan db:seed --class=AccountSeeder)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AccountSeeder::class,
            BoardSeeder::class,
            PortfolioSeeder::class,
            PageSeeder::class,
            ChatbotSeeder::class,
            InquirySeeder::class,
            ProjectSeeder::class,
            ReviewSeeder::class,
        ]);
    }
}
