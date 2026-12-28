# fuse.Lab_Brand_web

fuse.lab 브랜드 웹사이트 — 사용자 사이트, 고객 포털, 관리자 콘솔 (PHP 8.4 · Laravel 13 · MariaDB)

작업 규칙·구조·디자인 원본은 [AGENTS.md](AGENTS.md)

## 로컬 실행

필요: Docker Desktop

```sh
cp .env.example .env
docker compose up -d
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan storage:link
npm ci                                      # 윈도우에서 (Node 24). lock 파일을 바꾸지 않음
npm run dev                                 # Vite 개발 서버 (http://localhost:5173)
```

`vendor/` 는 도커 볼륨(`vendor`)에 설치됨. 윈도우 바인드 마운트로 읽으면 요청마다 vendor 수천 파일을 읽어 응답이 2~5초 걸리던 문제 때문. 컨테이너는 호스트의 `vendor/` 를 쓰지 않으므로 composer 는 항상 컨테이너에서 실행함 (`docker compose exec app composer install`)

Vite 는 윈도우에서 직접 실행함. 도커 node 서비스(`docker compose --profile dev up -d node`)로도 띄울 수 있지만 윈도우 바인드 마운트 I/O 와 파일 폴링 때문에 첫 로드가 40초 넘게 걸렸음 (윈도우 직접 실행은 약 1.3초). 호스트 `node_modules/` 와 도커 `node_modules` 볼륨은 서로 별개

| 주소 | 내용 |
| --- | --- |
| http://localhost:9001 | 사이트 |
| http://localhost:9001/admin | 관리자 (`admin@fuselab.example` / `password`) |
| http://localhost:9001/login | 고객 포털 (시안 고객 `kim@kumu.co.kr` / `password`) |
| http://localhost:8025 | 메일 확인 (Mailpit) |
| localhost:33060 | MariaDB (`fuselab` / `secret`) |

포트는 `.env` 의 `APP_PORT`, `FORWARD_DB_PORT`, `MAILPIT_UI_PORT` 로 바꿈 (`VITE_PORT` 는 도커 node 서비스에만 적용)

## 자주 쓰는 명령

```sh
docker compose exec app php artisan test          # 테스트 (DB fuselab_testing)
docker compose exec app ./vendor/bin/pint         # 코드 스타일
npm run build                                     # 프론트 운영 빌드 (윈도우에서, dev 서버를 끄고 실행)
./scripts/sync-motion.sh                          # ../fuselab-motion 디더판 → public/motion
docker compose exec app php artisan pages:sync-slots   # 화면 문구(slot) 목록 갱신

# DB 공유: 덤프 만들기 / 가져오기 (업로드 파일은 제외, 기존 테이블은 DROP 후 다시 만듦)
./scripts/dump-db.sh
docker compose exec -T db mariadb -ufuselab -psecret fuselab < database/dumps/fuselab.sql
tar -xzf database/dumps/storage-uploads.tar.gz   # 업로드 이미지 풀기 (저장소 루트에서)
```

## 배포 (카페24)

크론·SSH·composer 가 없는 호스팅 기준

1. 처음 한 번: 서버 `/www/.env` 를 FTP 로 올림 (`.env.example` 참고: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, DB 접속 정보, `MAIL_*`, `DEPLOY_TOKEN`, `SUBPAGE_SOURCE_EDIT=false` 권장). 이전 사이트 테이블이 남아 있는 DB 면 `DB_PREFIX=renew_` 를 넣어 이름이 겹치지 않게 함 (배포 뒤에는 바꾸지 않음)
2. GitHub 저장소 Secrets: `FTP_HOST`, `FTP_USER`, `FTP_PASSWORD`, `FTP_REMOTE_DIR`(`/www/`, 끝에 `/` 필수), `FTP_PROTOCOL`(선택), `DEPLOY_TOKEN` / Variables: `DEPLOY_URL`. 로컬 `.env`(`FTP_*`)와 `.env.production`(`DEPLOY_TOKEN`, `APP_URL`)에 적어 두고 Git Bash 에서 `./scripts/set-deploy-secrets.sh` 를 실행하면 한 번에 등록됨
3. (선택) Actions 화면에서 `deploy` 브랜치로 수동 실행하며 `dry_run` 을 켜면 올릴 목록만 확인. `deploy` 브랜치에 push → `.github/workflows/deploy.yml` 이 composer·npm 빌드 → FTP 업로드 → `POST /_deploy/migrate`(마이그레이션·storage:link·캐시) → 라이브 확인
4. 첫 배포 뒤 기본 관리자 만들기: 서버 `.env` 에 `ADMIN_SIGNUP_CODE` (승인 코드)를 정하고 `/admin/signup` 에서 그 코드로 가입 (가입하면 바로 로그인 가능). 코드를 비워 두면 회원가입이 닫힘. 이후 관리자 정지·재사용은 관리자 화면 '관리자 계정'에서

웹 루트(`/www`)에 앱 전체가 올라가며 루트 `.htaccess` 가 모든 요청을 `public/` 으로 넘김
