<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard)
    {
    }

    public function index(Request $request): View
    {
        return view('admin.dashboard.index', [
            'user' => $request->user(),
            'summary' => $this->dashboard->summary(),
            'activities' => $this->dashboard->recentActivities(),
        ]);
    }
}