<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 관리자 대시보드 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardStats $stats): View
    {
        $month = $stats->resolveMonth(is_string($request->query('month')) ? $request->query('month') : null);

        return view('admin.dashboard.index', $stats->overview($month));
    }
}
