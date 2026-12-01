<?php

namespace Database\Seeders;

use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * 관리자 견적문의 시안(Inquiries)의 표본 8건. 이메일을 기준으로 다시 실행해도 중복되지 않는다.
 */
class InquirySeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::query()->where('email', 'admin@fuselab.example')->value('id');

        foreach ($this->items() as $item) {
            $handled = $item['handled'] ?? false;
            unset($item['handled']);

            Inquiry::withTrashed()->firstOrNew(['email' => $item['email']])
                ->forceFill($item + [
                    'privacy_agreed' => true,
                    'handled_by' => $handled ? $adminId : null,
                    'updated_at' => $item['created_at'],
                ])
                ->save();
        }
    }

    /** 최신순 (시안의 no. 24 → 17) */
    private function items(): array
    {
        return [
            [
                'name' => '김하늘', 'company' => 'KUMU', 'email' => 'haneul.kim@kumu.example', 'phone' => '010-2481-0021',
                'budget' => '500만 – 1,000만 원', 'schedule' => '2027년 2월 오픈 희망',
                'message' => '반려견 브랜드 웹사이트 리뉴얼과 예약 기능 추가를 문의드립니다. 현재 사이트는 모바일에서 예약 흐름이 끊겨서 개선이 필요합니다.',
                'status' => InquiryStatus::Received, 'created_at' => '2026-11-26 10:12:00', 'ip_address' => '121.134.20.31',
            ],
            [
                'name' => '이도윤', 'company' => '스튜디오 오름', 'email' => 'doyun@studio-orm.example', 'phone' => '010-3392-1120',
                'budget' => '300만 – 500만 원', 'schedule' => '2026년 12월 중',
                'message' => '포트폴리오 사이트 제작 견적을 받고 싶습니다. 작업물 20여 점을 보여 주는 단출한 구성을 생각하고 있습니다.',
                'status' => InquiryStatus::Reviewing, 'created_at' => '2026-11-25 16:40:00', 'ip_address' => '175.223.11.84',
            ],
            [
                'name' => '박서연', 'company' => '(주)그린테이블', 'email' => 'seoyeon.park@greentable.co.kr', 'phone' => '02-555-0193',
                'budget' => '1,000만 – 2,000만 원', 'schedule' => '2027년 1월 오픈 희망',
                'message' => '자사몰 상세페이지 10종을 새로 디자인하고 퍼블리싱까지 맡기고 싶습니다. 기존 상세페이지는 모바일에서 이미지가 깨지는 문제가 있어 반응형 기준으로 다시 만들어야 합니다. 상품 촬영 이미지는 저희가 제공합니다.',
                'status' => InquiryStatus::Waiting, 'created_at' => '2026-11-24 14:32:00', 'ip_address' => '211.234.77.12',
                'admin_memo' => '11/25 전화 상담 완료. 상세페이지 레퍼런스 3개 메일로 받기로 함.', 'handled' => true,
            ],
            [
                'name' => '정민재', 'company' => null, 'email' => 'minjae.jung@mail.example', 'phone' => '010-7720-3381',
                'budget' => '100만 – 300만 원', 'schedule' => '2026년 12월 초',
                'message' => '랜딩페이지 1p 제작 문의입니다. 이벤트 신청 폼이 들어가야 합니다.',
                'status' => InquiryStatus::Done, 'created_at' => '2026-11-22 09:05:00', 'ip_address' => '59.15.202.4',
                'admin_memo' => '견적서 발송 후 계약 진행, 11/23 완료 처리.', 'handled' => true,
            ],
            [
                'name' => '최유나', 'company' => '블루밍랩', 'email' => 'yuna.choi@bloominglab.example', 'phone' => '010-1102-8890',
                'budget' => '미정', 'schedule' => '협의',
                'message' => '앱 MVP 기획부터 개발까지 가능한지 궁금합니다. 아이디어 단계이고 예산이 아직 정해지지 않았습니다.',
                'status' => InquiryStatus::Rejected, 'created_at' => '2026-11-20 18:21:00', 'ip_address' => '14.52.96.140',
                'admin_memo' => '현재 앱(네이티브) 개발은 범위 밖이라 안내 후 반려.', 'handled' => true,
            ],
            [
                'name' => '한지우', 'company' => '모노웍스', 'email' => 'jiwoo.han@monoworks.example', 'phone' => '010-4410-2231',
                'budget' => '1,500만 – 3,000만 원', 'schedule' => '2027년 2월',
                'message' => '브랜드 아이덴티티 + 웹사이트 패키지 견적 문의드립니다. 로고와 컬러 시스템부터 새로 잡고 싶습니다.',
                'status' => InquiryStatus::Reviewing, 'created_at' => '2026-11-18 11:48:00', 'ip_address' => '222.106.45.9',
            ],
            [
                'name' => '오세린', 'company' => '아틀리에 세린', 'email' => 'serin.oh@atelier-serin.example', 'phone' => '010-9921-0034',
                'budget' => '300만 – 500만 원', 'schedule' => '2027년 1월',
                'message' => '작가 포트폴리오 사이트, 영문 페이지 포함 견적이 궁금합니다. 작품 이미지가 크게 보이는 구성이면 좋겠습니다.',
                'status' => InquiryStatus::Waiting, 'created_at' => '2026-11-15 13:10:00', 'ip_address' => '110.70.55.201',
                'admin_memo' => '영문 페이지 범위 확인 후 회신 예정.', 'handled' => true,
            ],
            [
                'name' => '윤태오', 'company' => '(주)브릭스', 'email' => 'taeo.yoon@bricks.example', 'phone' => '02-3141-7700',
                'budget' => '1,000만 – 2,000만 원', 'schedule' => '2026년 12월 말',
                'message' => '기업 소개 사이트 리뉴얼을 문의드립니다. 현재 사이트는 5년 전 제작본이라 구조부터 다시 잡아야 합니다.',
                'status' => InquiryStatus::Done, 'created_at' => '2026-11-12 10:30:00', 'ip_address' => '203.248.12.66',
                'admin_memo' => '계약 완료, 프로젝트로 전환.', 'handled' => true,
            ],
        ];
    }
}
