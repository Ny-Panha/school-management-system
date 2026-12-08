<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserSecurityService $service) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'role', 'status']);
        $users = $this->service->paginateUsers($filters, 20);

        return view('pages.admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => UserRole::cases(),
            'statuses' => UserStatus::cases(),
        ]);
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'max:128'],
        ], [
            'new_password.required' => 'សូមបញ្ចូលពាក្យសម្ងាត់ថ្មី',
            'new_password.min' => 'ពាក្យសម្ងាត់ថ្មីត្រូវមានយ៉ាងតិច ៨ តួអក្សរ',
        ]);

        $this->service->resetPassword(
            $request->user(),
            $user,
            (string) $validated['new_password'],
        );

        return back()->with('status', "បានកំណត់ពាក្យសម្ងាត់ថ្មីសម្រាប់ {$user->full_name} ដោយជោគជ័យ");
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(UserStatus::values())],
        ]);

        try {
            $status = UserStatus::from((string) $validated['status']);
            $this->service->updateStatus($request->user(), $user, $status);
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        $label = $status === UserStatus::ACTIVE
            ? "បានបើកដំណើរការគណនី {$user->full_name} ឡើងវិញ"
            : "បានផ្អាកគណនី {$user->full_name} រួចរាល់";

        return back()->with('status', $label);
    }
}
