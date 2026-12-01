<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\Chatbot\ChatbotSettings;
use Illuminate\Database\Seeder;

class ChatbotSeeder extends Seeder
{
    /** 시안 기본값. 이미 저장된 설정(임시저장·API 키 포함)은 덮어쓰지 않음 */
    public function run(ChatbotSettings $settings): void
    {
        Setting::query()->firstOrCreate(
            ['key' => ChatbotSettings::KEY],
            ['value' => $settings->defaults()],
        );

        Setting::query()->firstOrCreate(
            ['key' => ChatbotSettings::AI_KEY],
            ['value' => ['api_key' => null, 'model' => ChatbotSettings::DEFAULT_MODEL, 'monthly_count' => 0, 'month' => null]],
        );
    }
}
