<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Services\DashboardSummaryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardSummaryService $dashboardSummaryService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $summary = $this->dashboardSummaryService->forWebUser($user);

        return view('pages.dashboard', [
            'user' => $user,
            'isAdmin' => $user->role === UserRole::ADMIN,
            'summary' => $summary,
        ]);
    }
}
