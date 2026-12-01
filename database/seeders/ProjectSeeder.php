<?php

namespace Database\Seeders;

use App\Enums\PaymentStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectStep;
use App\Enums\StepStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Admin\ProjectFileController;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * 시안용 고객(kim@kumu.co.kr / password)과 'KUMU 반려견 브랜드 웹사이트' 프로젝트 (디자인 단계, 68%)
 * 여러 번 실행해도 중복되지 않음. 업로드 산출물은 database/seeders/assets/project/ 의 작은 표본을 비공개 디스크에 복사
 */
class ProjectSeeder extends Seeder
{
    public const CUSTOMER_EMAIL = 'kim@kumu.co.kr';

    public const TITLE = 'KUMU 반려견 브랜드 웹사이트';

    public function run(): void
    {
        $customer = User::query()->updateOrCreate(
            ['email' => self::CUSTOMER_EMAIL],
            [
                'name' => '김고객',
                'password' => 'password',
                'role' => UserRole::Customer,
                'status' => UserStatus::Active,
                'phone' => '010-5678-1234',
                'company' => 'KUMU',
                'notify_email' => true,
                'notify_kakao' => true,
                'email_verified_at' => now(),
            ],
        );
        $customer->socialAccounts()->firstOrCreate(['provider' => 'kakao', 'provider_user_id' => 'seed-kakao-kim']);

        $project = Project::query()->updateOrCreate(
            ['customer_id' => $customer->id, 'title' => self::TITLE],
            [
                'manager_id' => User::query()->where('email', 'admin@fuselab.example')->value('id'),
                'current_step' => ProjectStep::Design,
                'progress' => 68,
                'status' => ProjectStatus::Active,
                'kickoff_on' => '2026-10-06',
                'opens_on' => '2026-12-18',
                'estimate_amount' => 12_800_000,
                'estimate_note' => 'VAT 별도 · 착수 시 확정된 금액',
                // 시연용 staging: 최종 검수 화면의 브라우저 프레임에 정적 시안 페이지를 띄움
                'staging_url' => rtrim((string) config('app.url'), '/').'/images/reviews/staging-demo.html',
                'site_url' => null,
                'maintenance_starts_on' => '2026-12-18',
                'maintenance_ends_on' => '2027-01-18',
            ],
        );

        $this->steps($project);
        $this->updates($project);
        $this->files($project);
        $this->payments($project);
    }

    /** 7단계 일정: 1~3 완료, 4 진행 중, 5~7 예정 */
    private function steps(Project $project): void
    {
        $rows = [
            1 => [StepStatus::Done, '2026-10-01', '2026-10-06', '2026-10-06'],
            2 => [StepStatus::Done, '2026-10-07', '2026-10-17', '2026-10-17'],
            3 => [StepStatus::Done, '2026-10-18', '2026-10-31', '2026-10-31'],
            4 => [StepStatus::Current, '2026-11-03', '2026-11-28', null],
            5 => [StepStatus::Upcoming, '2026-12-01', '2026-12-12', null],
            6 => [StepStatus::Upcoming, '2026-12-18', '2026-12-18', null],
            7 => [StepStatus::Upcoming, null, null, null],
        ];

        foreach ($rows as $no => [$status, $starts, $ends, $completed]) {
            $project->steps()->updateOrCreate(
                ['step_no' => $no],
                ['status' => $status, 'starts_on' => $starts, 'ends_on' => $ends, 'completed_on' => $completed],
            );
        }
    }

    private function updates(Project $project): void
    {
        $rows = [
            [4, '2026-11-18', '메인 · 서브 디자인 시안 v2 업로드'],
            [4, '2026-11-14', '1차 피드백 반영 — 컬러 · 메인 비주얼 교체'],
            [4, '2026-11-07', '디자인 시안 v1 공유'],
            [3, '2026-10-31', '와이어프레임 고객 컨펌 완료'],
            [2, '2026-10-17', '기획서 · 기능명세 승인 완료'],
        ];

        foreach ($rows as [$step, $date, $title]) {
            $update = $project->updates()->updateOrCreate(['title' => $title], ['step_no' => $step]);
            $this->stamp($update, $date);
        }
    }

    /** 산출물: Figma 는 외부 링크, 기획서·기능명세서는 표본 파일 (고객은 customer.files.download 로 받음) */
    private function files(Project $project): void
    {
        $rows = [
            [4, '2026-11-18', '디자인 시안 v2', 'Figma', ['url' => 'https://www.figma.com/design/kumu-design-v2', 'path' => null]],
            [3, '2026-10-31', '와이어프레임 v2', 'Figma', ['url' => 'https://www.figma.com/design/kumu-wireframe-v2', 'path' => null]],
            [2, '2026-10-17', '기능명세서_v1.1.xlsx', 'XLSX', ['sample' => 'spec-v1.1.xlsx']],
            [2, '2026-10-17', '기획서_v1.2.pdf', 'PDF', ['sample' => 'planning-v1.2.pdf']],
        ];

        $disk = Storage::disk(ProjectFileController::DISK);

        foreach ($rows as [$step, $date, $title, $kind, $source]) {
            $attributes = ['step_no' => $step, 'kind' => $kind, 'url' => $source['url'] ?? null, 'path' => $source['path'] ?? null];

            if (isset($source['sample'])) {
                $path = "projects/{$project->id}/seed-{$source['sample']}";
                $disk->put($path, (string) file_get_contents(database_path("seeders/assets/project/{$source['sample']}")));
                $attributes['path'] = $path;
                $attributes['size'] = $disk->size($path);
            }

            $file = $project->files()->updateOrCreate(['title' => $title], $attributes);
            $this->stamp($file, $date);
        }
    }

    private function payments(Project $project): void
    {
        $project->payments()->updateOrCreate(
            ['label' => '계약금 50%'],
            ['amount' => 6_400_000, 'status' => PaymentStatus::Paid, 'due_note' => null, 'paid_on' => '2026-10-06', 'sort_order' => 1],
        );
        $project->payments()->updateOrCreate(
            ['label' => '잔금 50%'],
            ['amount' => 6_400_000, 'status' => PaymentStatus::Pending, 'due_note' => '오픈 후 청구', 'paid_on' => null, 'sort_order' => 2],
        );
    }

    /** 시안 날짜로 생성 시각을 맞춤 (목록 정렬·표기용) */
    private function stamp(Model $model, string $date): void
    {
        $model->timestamps = false;
        $model->forceFill(['created_at' => "{$date} 10:00:00", 'updated_at' => "{$date} 10:00:00"])->save();
    }
}
