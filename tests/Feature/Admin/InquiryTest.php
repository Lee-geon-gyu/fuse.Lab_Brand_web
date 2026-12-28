<?php

namespace Tests\Feature\Admin;

use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InquiryTest extends TestCase
{
    use RefreshDatabase;

    private function inquiry(array $attributes = []): Inquiry
    {
        return Inquiry::query()->create($attributes + [
            'name' => '김하늘',
            'company' => 'KUMU',
            'email' => 'sky@kumu.test',
            'phone' => '010-2481-0021',
            'message' => '반려견 브랜드 웹사이트 리뉴얼 문의',
            'privacy_agreed' => true,
            'status' => InquiryStatus::Received,
            'ip_address' => '211.234.56.12',
        ]);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create(['name' => '운영자']);
    }

    public function test_only_active_admins_can_manage_inquiries(): void
    {
        $inquiry = $this->inquiry();

        $this->get(route('admin.inquiries.index'))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get(route('admin.inquiries.show', $inquiry))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->admin()->pending()->create())->patch(route('admin.inquiries.update', $inquiry), ['status' => 'done'])->assertRedirect(route('admin.login'));
        $this->assertSame(InquiryStatus::Received, $inquiry->fresh()->status);
    }

    public function test_list_shows_counts_per_status_tab(): void
    {
        $this->inquiry();
        $this->inquiry(['status' => InquiryStatus::Reviewing]);
        $this->inquiry(['status' => InquiryStatus::Reviewing]);
        $this->inquiry(['status' => InquiryStatus::Rejected]);

        $this->actingAs($this->admin())->get(route('admin.inquiries.index'))
            ->assertOk()
            ->assertSeeInOrder(['전체 4', '접수 완료 1', '검토 중 2', '답변 대기 0', '처리 완료 0', '반려 1'])
            ->assertSee('총 4건');
    }

    public function test_status_filter_limits_rows_but_not_tab_counts(): void
    {
        $this->inquiry(['name' => '접수자']);
        $this->inquiry(['name' => '검토자', 'status' => InquiryStatus::Reviewing]);

        $this->actingAs($this->admin())->get(route('admin.inquiries.index', ['status' => 'reviewing']))
            ->assertOk()->assertSee('검토자')->assertDontSee('접수자')->assertSee('전체 2');
    }

    public function test_search_matches_name_company_and_message(): void
    {
        $this->inquiry(['name' => '박서연', 'company' => '(주)그린테이블', 'message' => '쇼핑몰 상세페이지']);
        $this->inquiry(['name' => '이도윤', 'company' => '스튜디오 오름', 'message' => '포트폴리오 사이트 제작']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.inquiries.index', ['q' => '박서']))->assertSee('박서연')->assertDontSee('이도윤');
        $this->actingAs($admin)->get(route('admin.inquiries.index', ['q' => '오름']))->assertSee('이도윤')->assertDontSee('박서연');
        $this->actingAs($admin)->get(route('admin.inquiries.index', ['q' => '상세페이지']))->assertSee('박서연')->assertDontSee('이도윤');
    }

    public function test_search_treats_wildcards_literally(): void
    {
        $this->inquiry(['name' => '퍼센트', 'message' => '할인율 100% 요청']);
        $this->inquiry(['name' => '다른사람', 'message' => '일반 문의']);

        $this->actingAs($this->admin())->get(route('admin.inquiries.index', ['q' => '%']))
            ->assertSee('퍼센트')->assertDontSee('다른사람');
    }

    public function test_list_is_paginated(): void
    {
        foreach (range(1, 10) as $i) {
            $this->inquiry(['name' => "문의자{$i}"]);
        }
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.inquiries.index'))->assertSee('문의자10')->assertDontSee('문의자1<')->assertDontSee('문의자2<');
        $this->actingAs($admin)->get(route('admin.inquiries.index', ['page' => 2]))->assertSee('문의자2')->assertDontSee('문의자10');
    }

    public function test_detail_panel_shows_inquiry_with_masked_ip(): void
    {
        $handler = User::factory()->admin()->create(['name' => '담당자']);
        $inquiry = $this->inquiry(['budget' => '1,000만 – 2,000만 원', 'schedule' => '2027년 1월 오픈 희망']);
        $inquiry->forceFill(['handled_by' => $handler->id, 'admin_memo' => '전화 상담 완료'])->save();

        $this->actingAs($this->admin())->get(route('admin.inquiries.show', $inquiry))
            ->assertOk()
            ->assertSee('김하늘 님의 문의')
            ->assertSee('sky@kumu.test')
            ->assertSee('1,000만 – 2,000만 원')
            ->assertSee('동의함')
            ->assertSee('211.234.***.12', false)
            ->assertDontSee('211.234.56.12')
            ->assertSee('담당자')
            ->assertSee('전화 상담 완료');
    }

    public function test_update_saves_status_memo_and_handler(): void
    {
        $inquiry = $this->inquiry();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('admin.inquiries.update', ['inquiry' => $inquiry, 'status' => 'received', 'q' => '김']), ['status' => 'waiting', 'admin_memo' => '레퍼런스 메일로 받기로 함'])
            ->assertRedirect(route('admin.inquiries.show', ['inquiry' => $inquiry, 'status' => 'received', 'q' => '김']).'#inquiry-detail')
            ->assertSessionHas('status');

        $inquiry->refresh();
        $this->assertSame(InquiryStatus::Waiting, $inquiry->status);
        $this->assertSame('레퍼런스 메일로 받기로 함', $inquiry->admin_memo);
        $this->assertSame($admin->id, $inquiry->handled_by);
    }

    public function test_update_rejects_unknown_status(): void
    {
        $inquiry = $this->inquiry();

        $this->actingAs($this->admin())->patch(route('admin.inquiries.update', $inquiry), ['status' => 'bogus'])->assertSessionHasErrors('status');

        $this->assertSame(InquiryStatus::Received, $inquiry->fresh()->status);
    }

    public function test_destroy_soft_deletes_and_hides_from_list(): void
    {
        $inquiry = $this->inquiry(['name' => '지울사람']);

        $this->actingAs($this->admin())->delete(route('admin.inquiries.destroy', $inquiry))
            ->assertRedirect(route('admin.inquiries.index'))->assertSessionHas('status');

        $this->assertSoftDeleted($inquiry);
        $this->actingAs($this->admin())->get(route('admin.inquiries.index'))
            ->assertSee('총 0건')
            ->assertViewHas('inquiries', fn ($inquiries) => $inquiries->total() === 0);
        $this->actingAs($this->admin())->get(route('admin.inquiries.show', $inquiry))->assertNotFound();
    }
}
