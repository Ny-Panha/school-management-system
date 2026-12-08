<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserSecurityService;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use App\Support\UserProfileFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private readonly UserSecurityService $service) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->service->paginateUsers(
            $request->only(['search', 'role', 'status']),
            ApiPagination::limit($request),
        );

        $items = collect($paginator->items())
            ->map(fn (User $u): array => UserProfileFormatter::summary($u))
            ->values()
            ->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $newPassword = $request->input('new_password') ?? $request->input('newPassword');
        $request->merge(['new_password' => $newPassword]);

        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'max:128'],
        ], [
            'new_password.required' => 'សូមបញ្ចូលពាក្យសម្ងាត់ថ្មី',
            'new_password.min' => 'ពាក្យសម្ងាត់ថ្មីត្រូវមានយ៉ាងតិច ៨ តួអក្សរ',
        ]);

        $revoked = $this->service->resetPassword(
            $request->user(),
            $user,
            (string) $validated['new_password'],
        );

        return ApiResponse::success([
            'user' => UserProfileFormatter::summary($user->fresh()),
            'revokedTokens' => $revoked,
        ], 'បានកំណត់ពាក្យសម្ងាត់ថ្មីឡើងវិញដោយជោគជ័យ');
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(UserStatus::values())],
        ], [
            'status.required' => 'សូមជ្រើសរើសស្ថានភាពគណនី',
        ]);

        $status = UserStatus::from((string) $validated['status']);
        $updated = $this->service->updateStatus($request->user(), $user, $status);

        $message = $status === UserStatus::ACTIVE
            ? 'បានបើកដំណើរការគណនីឡើងវិញដោយជោគជ័យ'
            : 'បានផ្អាកគណនីដោយជោគជ័យ';

        return ApiResponse::success(
            UserProfileFormatter::summary($updated),
            $message,
        );
    }
}
