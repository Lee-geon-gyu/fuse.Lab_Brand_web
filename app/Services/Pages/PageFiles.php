<?php

namespace App\Services\Pages;

use App\Models\Page;
use Illuminate\Support\Facades\File;

/**
 * 페이지에 속한 Blade 파일을 찾는다 (경로는 모두 뷰 폴더(config pages.views_path) 기준 상대 경로, 구분자는 /).
 *
 * - 편집 대상(editable): 페이지 view 가 가리키는 파일과 폴더 (view 'site.home' → site/home.blade.php, site/home/**.blade.php)
 * - 문구를 찾을 대상(scannable): 편집 대상 + config pages.scan_dirs 아래 모든 Blade 파일
 */
final class PageFiles
{
    public function root(): string
    {
        return rtrim(str_replace('\\', '/', (string) config('pages.views_path')), '/');
    }

    /** @return list<string> */
    public function editable(Page $page): array
    {
        if ($page->kind !== 'blade' || ! $page->view) {
            return [];
        }

        $segments = explode('.', $page->view);
        foreach ($segments as $segment) {
            if (! preg_match('/^[A-Za-z0-9_-]+$/', $segment)) {
                return [];
            }
        }

        $base = implode('/', $segments);
        $files = [];

        if (is_file($this->root().'/'.$base.'.blade.php')) {
            $files[] = $base.'.blade.php';
        }

        return [...$files, ...$this->bladeFilesIn($base)];
    }

    /** @return list<string> */
    public function scannable(Page $page): array
    {
        return array_values(array_unique([...$this->editable($page), ...$this->scanDirFiles()]));
    }

    /** @return list<string> */
    public function scanDirFiles(): array
    {
        $files = [];
        foreach ((array) config('pages.scan_dirs') as $dir) {
            array_push($files, ...$this->bladeFilesIn(trim((string) $dir, '/')));
        }

        return array_values(array_unique($files));
    }

    /**
     * 편집 대상 파일의 실제 경로. 목록에 없는 경로(../ 탈출 포함)면 null
     */
    public function editablePath(Page $page, string $relative): ?string
    {
        if (! in_array($relative, $this->editable($page), true)) {
            return null;
        }

        $path = realpath($this->root().'/'.$relative);
        $root = realpath($this->root());

        if ($path === false || $root === false) {
            return null;
        }

        $path = str_replace('\\', '/', $path);
        $root = str_replace('\\', '/', $root);

        return str_starts_with($path, $root.'/') ? $path : null;
    }

    public function read(string $relative): string
    {
        $path = $this->root().'/'.$relative;

        return is_file($path) ? (string) file_get_contents($path) : '';
    }

    /** @return list<string> 폴더 아래 *.blade.php 를 이름순으로 */
    private function bladeFilesIn(string $dir): array
    {
        $absolute = $this->root().'/'.$dir;
        if ($dir === '' || ! is_dir($absolute)) {
            return [];
        }

        $files = [];
        foreach (File::allFiles($absolute) as $file) {
            $name = str_replace('\\', '/', $file->getPathname());
            if (str_ends_with($name, '.blade.php')) {
                $files[] = ltrim(substr($name, strlen($this->root())), '/');
            }
        }

        sort($files);

        return $files;
    }
}
