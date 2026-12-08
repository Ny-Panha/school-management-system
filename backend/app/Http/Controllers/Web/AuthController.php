<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly UserSecurityService $securityService) {}

    public function showLogin(): View
    {
        return view('pages.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string', 'max:128'],
            'remember' => ['nullable', 'boolean'],
        ], [
            'identifier.required' => 'សូមបញ្ចូលអ៊ីមែល ឬឈ្មោះអ្នកប្រើប្រាស់',
            'password.required' => 'សូមបញ្ចូលពាក្យសម្ងាត់',
        ]);

        $identifier = strtolower(trim((string) $credentials['identifier']));

        $user = User::query()
            ->where(function ($query) use ($identifier): void {
                $query->whereRaw('LOWER(email) = ?', [$identifier])
                    ->orWhereRaw('LOWER(username) = ?', [$identifier]);
            })
            ->first();

        if (! $user || ! Hash::check((string) $credentials['password'], $user->password_hash)) {
            return back()
                ->withInput($request->only('identifier', 'remember'))
                ->withErrors(['identifier' => 'អ៊ីមែល/ឈ្មោះអ្នកប្រើប្រាស់ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ']);
        }

        if ($user->status !== UserStatus::ACTIVE) {
            return back()
                ->withInput($request->only('identifier', 'remember'))
                ->withErrors(['identifier' => 'គណនីរបស់អ្នកត្រូវបានផ្អាក ឬមិនសកម្ម']);
        }

        if (! $user->hasRole(UserRole::ADMIN, UserRole::TEACHER)) {
            abort(403, 'គណនីសិស្ស និងអាណាព្យាបាល សូមប្រើប្រាស់កម្មវិធីទូរស័ព្ទ (Mobile App)');
        }

        Auth::guard('web')->login($user, (bool) ($credentials['remember'] ?? false));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'ចាកចេញពីប្រព័ន្ធជោគជ័យ');
    }

    public function showChangePassword(): View
    {
        return view('pages.account.password');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'max:128'],
            'new_password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ], [
            'current_password.required' => 'សូមបញ្ចូលពាក្យសម្ងាត់បច្ចុប្បន្ន',
            'new_password.required' => 'សូមបញ្ចូលពាក្យសម្ងាត់ថ្មី',
            'new_password.min' => 'ពាក្យសម្ងាត់ថ្មីត្រូវមានយ៉ាងតិច ៨ តួអក្សរ',
            'new_password.confirmed' => 'ការបញ្ជាក់ពាក្យសម្ងាត់ថ្មីមិនត្រូវគ្នាទេ',
        ]);

        try {
            $this->securityService->changePassword(
                $request->user(),
                (string) $validated['current_password'],
                (string) $validated['new_password'],
            );
        } catch (BusinessRuleException $e) {
            return back()->withErrors(['current_password' => $e->getMessage()]);
        }

        $request->session()->regenerate();

        return back()->with('status', 'បានប្តូរពាក្យសម្ងាត់ដោយជោគជ័យ និងបានចាកចេញពីឧបករណ៍ផ្សេងៗរួចរាល់');
    }
}
