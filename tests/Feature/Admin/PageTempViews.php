<?php

namespace Tests\Feature\Admin;

use Illuminate\Support\Facades\File;

/** 테스트마다 임시 뷰 폴더를 만들어 pages.views_path 로 씀 (실제 resources/views 를 건드리지 않음) */
trait PageTempViews
{
    protected string $viewsRoot;

    protected function setUpTempViews(array $scanDirs = ['site']): void
    {
        $this->viewsRoot = storage_path('framework/testing/pages-'.bin2hex(random_bytes(4)));
        File::ensureDirectoryExists($this->viewsRoot);
        config(['pages.views_path' => $this->viewsRoot, 'pages.scan_dirs' => $scanDirs]);
    }

    protected function tearDownTempViews(): void
    {
        File::deleteDirectory($this->viewsRoot);
    }

    protected function writeView(string $relative, string $content): string
    {
        $path = $this->viewsRoot.'/'.$relative;
        File::ensureDirectoryExists(dirname($path));
        file_put_contents($path, $content);

        return $path;
    }
}
