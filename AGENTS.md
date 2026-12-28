# AGENTS.md

fuse.lab 브랜드 웹사이트. Figma 시안을 퍼블리싱하고 Laravel 위에 사용자 사이트·고객 포털·관리자 콘솔을 구현한다.
이전 버전(순수 PHP)은 형제 폴더 `../fuseLab` 에 있으며 기능 동작(문구 slot, 챗봇 규칙, 견적문의 흐름 등)의 참고용이다.

## 언어

- 답변, 진행 보고, 커밋 메시지 설명, 문서, 코드 주석은 한국어. 코드·명령어·경로·식별자는 원문 그대로.

## 디자인 원본

- Figma `MCP-for-Claude` (fileKey `PLeGQW45Lj4ldp2s51tVgp`) 의 **Page 5** (`333:8770`)
- 화면 프레임

| 영역 | 화면 | 노드 |
| --- | --- | --- |
| 사이트 | 메인 (`최종`) | `333:11401` |
| 사이트 | 헤더 · 히어로 (`header`, 최종의 Hero 6 보다 최신. MENU 패널 열린 상태 포함) | `345:10294` |
| 사이트 | 포트폴리오 목록 / 호버 상태 | `333:10358` / `333:9300` |
| 사이트 | 포트폴리오 상세 | `333:8772` |
| 사이트 | 로더 (`loader최종`, 섹션 `로더 시안`. 세션당 한 번, `resources/js/site/stage/loader.js`) | `333:18141` / `333:18087` |
| 고객 | 로그인 · 회원가입 | `333:16249` · `333:16285` |
| 고객 | 마이페이지 | `333:15712` |
| 고객 | A 문서 확인 · B 화면 리뷰(핀 작성 · 수정 요청 확인) · C 최종 검수 · D 유지보수 | `333:16028` · `333:15954` · `333:15987` · `333:16130` · `333:16184` |
| 고객 | 컴포넌트 (Button · OAuthButton · Input · Checkbox · Step · Phase · ReviewBar · Pin · FeedbackItem) | 섹션 `333:15621` |
| 관리자 | 로그인 · 회원가입 · 대시보드 | `333:16687` · `333:16720` · `333:16751` |
| 관리자 | 견적문의 · 게시판 목록 · 게시글 작성 · 게시판 관리 | `333:16965` · `333:17119` · `333:17261` · `333:17335` |
| 관리자 | 포트폴리오 목록 · 등록 · 서브페이지 목록 · 편집 · 챗봇 설정 | `333:17475` · `333:17632` · `333:17712` · `333:17834` · `333:17965` |
| 관리자 | 컴포넌트 (Nav · NavItem · PageHeader · Status · Tab · Toggle · Select) | 섹션 `333:16624` |
| 공통 | 서명 (STEP 01 동의 및 서명) | 섹션 `333:16344` |

- 시안은 1920 데스크톱 기준. 구현은 반응형(모바일 360px 까지)으로 하되 1920 에서 시안과 맞춘다.
- Figma 에셋은 `public/images/` 아래에 내려받아 쓴다. Figma 임시 URL 을 코드에 남기지 않는다.
- 메인 히어로의 이미지 자리는 형제 폴더 `../fuselab-motion` 의 모션그래픽(디더판)으로 채운다.
  `./scripts/sync-motion.sh` 가 `public/motion/` 으로 복사하고 히어로가 `/motion/index.html?clean=1` 을 iframe 으로 띄운다.
  모션을 고친 뒤에는 이 스크립트를 다시 실행해 커밋한다 (`public/motion/REVISION` 에 원본 커밋이 남음).

## 기술 스택

- PHP 8.4, Laravel 13, MariaDB 10.11 (운영 카페24 MariaDB 10.x 호환: 11.x 전용 기능 금지)
- Blade + Tailwind CSS 4 + Alpine.js, Vite 빌드. 슬라이드는 **Swiper**(`resources/js/lib/slider.js`), 애니메이션은 **GSAP**+ScrollTrigger(`resources/js/lib/motion.js`)로 통일하고 다른 방식(직접 만든 캐러셀·IntersectionObserver 등장 효과·CSS keyframes 연출)은 쓰지 않음. CSS transition 은 hover·열고 닫기 같은 단순 상태 변화에만. 글꼴은 npm(@fontsource, pretendard)으로 자체 호스팅
  - 메인 연출은 `resources/js/site/stage/`(장면별 파일 + 원시 WebGL2)와 `resources/css/site/home-motion.css`. 메인에서만 따로 불러옴
  - 포트폴리오 연출은 `resources/js/site/stage/portfolio.js`(목록)·`portfolio-detail.js`(상세, 화면 캡처 배경은 `screens.js`)·`portfolio-shared.js`(공용) (그 화면에서만 따로 불러옴. 히어로·하단의 스스로 움직이는 파티클은 `stage/flow.js`, 픽셀·제목 도우미는 메인과 같이 씀). 첫 화면 가림은 `site/portfolio/_motion-gate.blade.php`
  - 장면 고정은 ScrollTrigger pin 대신 CSS `position: sticky` + 고정 높이. 문서 높이가 처음부터 정해져 뒤로 가기·`/#services` 위치가 어긋나지 않음. 스무스 스크롤 라이브러리도 같은 이유로 쓰지 않음
  - `prefers-reduced-motion`·WebGL 실패·JS 없음이면 시안 그대로의 정적 화면이 나와야 함
- 간편 로그인: laravel/socialite (+ socialiteproviders/kakao)
- 챗봇 AI: Anthropic Messages API (`Http` 클라이언트), 실패 시 규칙 기반 응답

## 로컬 개발 (Docker)

```sh
cp .env.example .env              # 처음 한 번
docker compose up -d              # app(php-fpm 8.4) · web(nginx) · db(mariadb) · mailpit
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
npm ci                            # 윈도우에서 (Node 24). 처음 한 번, package-lock.json 이 바뀌면 다시 (install 은 lock 파일을 바꿈)
npm run dev                       # Vite 개발 서버 (HMR, http://localhost:5173). 윈도우에서 직접 실행
```

- 사이트 `http://localhost:9001`, 메일 확인 `http://localhost:8025`, DB `localhost:33060` (`fuselab`/`secret`)
- PHP·artisan·composer 는 컨테이너에서: `docker compose exec app php artisan ...` (app 컨테이너는 `www-data` 로 돌아 php-fpm 과 파일 권한이 같음)
- `vendor/` 는 도커 볼륨에 있음 (윈도우 바인드 마운트로 읽으면 요청당 2~5초). 호스트 쪽 `vendor/` 는 컨테이너가 쓰지 않으므로 composer 는 반드시 컨테이너에서
- Vite 는 윈도우에서 직접 돌린다. 도커 node 서비스(`--profile dev`)로 띄우면 윈도우 바인드 마운트 I/O 와 폴링 때문에 첫 로드가 40초 이상 걸림 (윈도우 직접 실행은 약 1.3초). 호스트 `node_modules/` 와 도커 `node_modules` 볼륨은 서로 별개
- 새 도커 볼륨(`vendor` 등)이 root 소유로 만들어져 `composer install` 이 실패하면: `docker compose exec -u root app chown -R www-data:www-data /var/www/html/vendor`
- 문구(slot) 다시 읽기: `docker compose exec app php artisan pages:sync-slots [페이지key]` (관리자 서브페이지 목록의 '문구 다시 읽기' 버튼과 같음). Blade 에 slot() 을 추가·삭제한 뒤 실행
- 프론트 빌드: 윈도우에서 `npm run build` (dev 서버를 끄고 실행. `public/hot` 이 남아 있으면 빌드 파일 대신 dev 서버를 찾음). 도커로 하려면 `docker compose run --rm node sh -c "npm install && npm run build"`
- 테스트: `docker compose exec app php artisan test` (테스트 DB `fuselab_testing`, `docker/mariadb/01-testing.sql`)
- 코드 스타일: `docker compose exec app ./vendor/bin/pint`
- 기본 관리자: ID `admin` (또는 `admin@fuselab.example`) / `password` (`AccountSeeder`). 관리자 회원가입은 `ADMIN_SIGNUP_CODE` 승인 코드가 있어야 함 (`.env.example` 참고)

## 크론 없는 운영 전제

운영 호스팅(카페24)에는 크론·큐 워커·SSH 가 없다고 보고 만든다.

- `QUEUE_CONNECTION=sync`. 잡 테이블 없음. 메일·알림은 요청 안에서 바로 보내거나 `defer()` 로 응답 뒤에 처리
- 스케줄러(`Schedule`)·`schedule:run` 쓰지 않음. 주기 작업이 필요하면 요청 시점 처리(예: `TrackVisit` 일별 합계) 또는 관리자 화면 버튼으로
- 세션·캐시는 `database` 드라이버 (청소는 Laravel 의 요청 시 확률 청소에 맡김)
- 배포 후 마이그레이션은 `POST /_deploy/migrate` (DEPLOY_TOKEN 보호, GitHub Actions 가 호출)

## 구조

| 경로 | 내용 |
| --- | --- |
| `routes/site/*.php` | 사용자 사이트 기능별 (`home`, `portfolio.*`, `pages.show`, `privacy`, `terms`, `inquiries.store`, `chatbot.*`). 화면 GET 에는 `track-visit` |
| `routes/customer/*.php` | 고객 포털 기능별 (`login`, `register`, `logout`, `social.*`, `customer.*` = `/my`) |
| `routes/admin/*.php` | 관리자 콘솔 기능별 (`/admin`, 이름 `admin.*`). `routes/web.php` 가 폴더의 파일을 모두 불러옴 |
| `app/Http/Controllers/{Site,Customer,Admin}/` | 영역별 컨트롤러 |
| `app/Http/Requests/{Site,Customer,Admin}/` | 폼 검증 (FormRequest) |
| `app/Models`, `app/Enums` | 모델·상태값. 상태 문자열은 Enum 으로만 다룸 (`label()` 이 화면 표기) |
| `app/Services/` | 여러 컨트롤러가 쓰는 도메인 로직 (챗봇, 슬롯 스캔 `Services/Pages` 등) |
| `app/Support/Slots.php`, `app/helpers.php` | 관리자가 바꾸는 화면 문구 `slot()` |
| `app/Support/AuthSession.php`, `app/Http/Middleware/UseAdminGuard.php` | 관리자(`admin`)·고객(`web`) 로그인 가드 분리 |
| `app/Http/Middleware/PreventPrivateCache.php` | 로그인한 사람의 HTML·로그인 화면을 `no-store` 로 (로그아웃·저장 뒤 뒤로 가기에 옛 화면이 안 보이게) |
| `app/Http/Middleware/ReplaceHistory.php`, `resources/js/lib/forms.js` | 고객·관리자 POST 폼 공통: fetch 로 보내고 현재 방문 기록을 결과 화면으로 바꿔치기. `data-native`(기본 제출), `data-push`(결과를 새 기록으로), `data-guard`(작성 중 이탈 확인) |
| `resources/views/layouts/` | `site`(사용자), `customer`(마이페이지: site + 고객 서브내비), `customer-auth`(고객 로그인·가입), `review`(고객 확인 화면 A~D 전체 화면), `admin`(관리자 메뉴 포함), `admin-auth`(관리자 로그인·가입·비밀번호 재설정) |
| `resources/views/components/{site,admin,customer,chatbot}/` | Figma 컴포넌트에 대응하는 Blade 컴포넌트 (`chatbot/widget` 은 사용자 위젯과 관리자 미리보기가 같이 씀. `customer/terms-body`·`terms-modal` 은 회원가입·문의 폼·`/privacy`·`/terms` 가 같이 쓰는 약관 본문과 보기 창) |
| `lang/ko/` | 한국어 검증·인증 메시지 (`APP_LOCALE=ko`) |
| `resources/views/{site,customer,admin}/` | 화면 |
| `config/pages.php` | 서브페이지 관리 설정: 소스 직접 편집 `SUBPAGE_SOURCE_EDIT`(운영 기본 false 권장)·허용 환경 `SUBPAGE_SOURCE_ENVIRONMENTS`(기본 `local,testing`), 문구 스캔 폴더, 백업 개수 |
| `resources/css/{site,admin,customer}/*.css` | Tailwind 로 표현하기 어려운 기능별 스타일. 영역 파일(`site.css` 등)이 모아서 `app.css` 로 들어감 |
| `resources/fonts/` | 외곽선 글자 전용 `Geist Outline` (@fontsource/geist 600·700 의 겹친 윤곽을 합친 사본). 외곽선만 그리는 Geist 글자는 `--font-outline` 을 씀 |
| `resources/js/lib/focus.js`, `resources/css/focus.css` | 전 영역 공통 키보드 초점: `role="dialog" aria-modal="true"` 창의 초점 이동·가두기·되돌리기, 초점 테두리, 본문 바로가기(`<x-skip-link>`). `x-admin.toggle` 은 `label`(읽어 주는 이름) 필수 |
| `resources/js/lib/fields.js`, `resources/css/fields.css` | 고객·관리자 공통: `<select>`·날짜·월·시간 입력을 누르면 직접 만든 창을 띄움. 화면에는 기본 `<select>`·`<input type="date">` 를 그대로 쓰면 됨 (터치 기기는 기본 입력기) |
| `resources/js/{site,customer,admin}.js` | 영역별 진입점. 기능 모듈 `resources/js/{영역}/{기능}.js` 가 Alpine 컴포넌트 묶음을 default export 하면 진입점이 등록 |
| `public/images/` | Figma 에서 받은 정적 에셋 (`brand/`, `ui/`, 화면별 폴더) |
| `public/motion/` | 히어로 모션그래픽 사본 (직접 수정 금지, `scripts/sync-motion.sh`) |
| `storage/app/public/` | 공개 업로드 (포트폴리오·리뷰 화면·챗봇 아이콘·서명, `php artisan storage:link`) |
| `storage/app/private/` | 비공개 업로드 (고객 산출물 `projects/{id}/`, 권한 확인 후 `customer.files.download` 로만 내려받음) |
| `database/seeders/assets/` | 시더가 복사하는 표본 이미지·파일 |
| `docker/`, `compose.yaml` | 로컬 개발 전용 |

## 코드 규칙

- Laravel 기본 관례를 따른다: 리소스 컨트롤러, FormRequest 검증, 라우트 모델 바인딩, Eloquent 관계, Blade 컴포넌트
- 모델 속성은 `#[Fillable]` 속성(attribute)과 `casts()` 메서드로 적는다 (기존 모델과 같은 방식)
- 쿼리는 Eloquent/쿼리 빌더 바인딩만. 문자열로 SQL 조립 금지
- 출력은 `{{ }}`. `{!! !!}` 는 관리자가 입력한 HTML(서브페이지 HTML·CSS·JS, html 슬롯)에만
- 상태 변경은 POST/PUT/PATCH/DELETE + CSRF. 관리자 화면은 `auth` + `admin` 미들웨어, 고객 포털은 `auth` + `customer`
- 로그인 가드 분리: 관리자는 `admin` 가드, 고객은 `web` 가드 (같은 `users` 테이블, 한 브라우저에서 동시 로그인 가능)
  - `/admin/*` 라우트는 `admin.guard`(`UseAdminGuard`)가 기본 가드를 `admin` 으로 바꾸므로 그 안에서는 `auth`, `Auth::user()`, `$request->user()` 를 그대로 씀
  - 로그인 처리는 `Auth::guard('admin'|'web')->login()` 처럼 가드를 적고, 로그아웃은 `AuthSession::logout($request, 가드)` (다른 가드 로그인을 지우지 않음)
  - 테스트의 `actingAs($user)` 는 두 가드에 모두 로그인시킴 (`tests/TestCase.php`). 가드별 확인은 `assertAuthenticatedAs($user, 'admin')`, `assertGuest('admin')`
- 고객은 자기 프로젝트만 접근 (정책 `ProjectPolicy`). 다른 고객 프로젝트는 404
- 비밀값(API 키 등)은 `.env` 또는 암호화 캐스트(`encrypted`)로 저장. 코드에 하드코딩 금지
- 사용자 화면에서 관리자가 바꿀 문구는 `{{ slot('키', '기본 문구') }}` (여러 줄 `'multiline'`, HTML `'html'`, 가공 전 값 `slot_value()`)
  - 키는 `{페이지}.{영역}.{이름}` (예: `portfolio.hero.title`). 키·기본값·유형은 문자열 리터럴로 적는다 (관리자 화면이 소스를 읽어 칸을 만듦)
- 변수로 출력하는 칸은 넘침 처리: 한 줄 레이블 → `truncate` + `title`, 카드 제목 → `line-clamp-*`, 본문 → 줄바꿈. flex/grid 자식은 `min-w-0`
- 업로드는 `public` 디스크, 이미지 검증(`image|mimes:jpg,jpeg,png,webp,gif|max:10240`)
- 테이블 변경은 새 마이그레이션 파일로 (이미 운영에 적용된 마이그레이션은 수정 금지)
- 새 기능에는 Feature 테스트를 둔다 (권한, 검증 실패, 정상 흐름)

## 문서 유지

- 실행 방법·포트·배포 절차가 바뀌면 이 파일과 `README.md` 를 같은 작업에서 고친다
- 라우트 파일·레이아웃·공통 컴포넌트를 추가하면 위 `구조` 표를 고친다

## 배포 (카페24)

- `deploy` 브랜치에 push 하면 GitHub Actions(`.github/workflows/deploy.yml`)가 composer(--no-dev)·npm 빌드 후 FTP 로 올리고 `/_deploy/migrate` 를 호출한다
- 서버의 `.ftp-deploy-sync-state.json` 을 기준으로 바뀐 파일만 올라간다. 이 파일을 지우면 전체를 다시 올리다가 카페24 의 900초 제한(전송 없으면 연결 끊김)에 걸리므로 지우지 않는다
- 이전 사이트로 되돌리기: 서버의 `.htaccess.old-site` 를 `.htaccess` 로 바꾼다 (이전 파일과 DB 는 그대로 있고 새 테이블은 `renew_` 로 시작)
- 웹 루트(`/www`)에 앱 전체가 올라가며 루트 `.htaccess` 가 요청을 `public/` 으로 넘기고 나머지 경로를 막는다
- 운영 `.env` 는 서버에만 둔다 (FTP 로 직접 업로드, 저장소 제외)
