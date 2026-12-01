<?php

namespace Tests\Feature\Customer;

use App\Http\Controllers\Admin\ProjectFileController;
use App\Models\Project;
use App\Models\ProjectFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalFileTest extends TestCase
{
    use RefreshDatabase;

    /** DB 기본값(알림 설정 등)까지 채워진 고객 */
    private function customer(array $attributes = []): User
    {
        return User::factory()->create($attributes)->fresh();
    }

    private function upload(User $customer): ProjectFile
    {
        Storage::fake(ProjectFileController::DISK);
        $project = Project::query()->create(['customer_id' => $customer->id, 'title' => 'P']);
        Storage::disk(ProjectFileController::DISK)->put("projects/{$project->id}/spec.pdf", 'PDF-DATA');

        return $project->files()->create(['title' => '기획서_v1.2', 'kind' => 'PDF', 'path' => "projects/{$project->id}/spec.pdf", 'size' => 8]);
    }

    public function test_owner_downloads_uploaded_file_with_its_title(): void
    {
        $owner = $this->customer();
        $file = $this->upload($owner);

        $response = $this->actingAs($owner)->get(route('customer.files.download', $file))->assertOk();

        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('pdf', $response->headers->get('content-disposition'));
    }

    public function test_other_customers_and_guests_cannot_download(): void
    {
        $file = $this->upload($this->customer());

        $this->actingAs($this->customer())->get(route('customer.files.download', $file))->assertNotFound();
        $this->post('/logout');
        $this->get(route('customer.files.download', $file))->assertRedirect(route('login'));
    }

    public function test_admin_accounts_are_refused_by_the_customer_route(): void
    {
        $file = $this->upload($this->customer());

        $this->actingAs(User::factory()->admin()->create())->get(route('customer.files.download', $file))->assertForbidden();
    }

    public function test_external_link_files_redirect_to_the_link(): void
    {
        $owner = $this->customer();
        $project = Project::query()->create(['customer_id' => $owner->id, 'title' => 'P']);
        $file = $project->files()->create(['title' => '디자인 시안 v2', 'kind' => 'Figma', 'url' => 'https://www.figma.com/design/abc']);

        $this->actingAs($owner)->get(route('customer.files.download', $file))->assertRedirect('https://www.figma.com/design/abc');
    }

    public function test_missing_stored_file_is_404(): void
    {
        $owner = $this->customer();
        $file = $this->upload($owner);
        Storage::disk(ProjectFileController::DISK)->delete($file->path);

        $this->actingAs($owner)->get(route('customer.files.download', $file))->assertNotFound();
    }

    public function test_portal_lists_files_with_download_and_external_links(): void
    {
        $owner = $this->customer();
        $file = $this->upload($owner);
        $file->project()->first()->files()->create(['title' => '와이어프레임 v2', 'kind' => 'Figma', 'url' => 'https://www.figma.com/design/wf']);

        $this->actingAs($owner)->get('/my')->assertOk()
            ->assertSee(route('customer.files.download', $file), false)
            ->assertSee('https://www.figma.com/design/wf', false);
    }
}
