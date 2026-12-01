-- 테스트 전용 DB (phpunit.xml 의 DB_DATABASE)
CREATE DATABASE IF NOT EXISTS fuselab_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON fuselab_testing.* TO 'fuselab'@'%';
