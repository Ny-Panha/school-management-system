<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ChangePasswordRequest;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Models\User;
use App\Services\UserSecurityService;
use App\Support\ApiResponse;
use App\Support\UserProfileFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private readonly UserSecurityService $securityService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $identifier = strtolower(trim((string) $validated['identifier']));

        $user = User::query()
            ->where(function ($query) use ($identifier): void {
                $query->whereRaw('LOWER(email) = ?', [$identifier])
                    ->orWhereRaw('LOWER(username) = ?', [$identifier]);
            })
            ->first();

        if (! $user || ! Hash::check((string) $validated['password'], $user->password_hash)) {
            return ApiResponse::error(
                'UNAUTHORIZED',
                'អ៊ីមែល/ឈ្មោះអ្នកប្រើប្រាស់ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ',
                401,
            );
        }

        if ($user->status !== UserStatus::ACTIVE) {
            return ApiResponse::error(
                'FORBIDDEN',
                'គណនីរបស់អ្នកត្រូវបានផ្អាក ឬមិនសកម្ម',
                403,
            );
        }

        $user->forceFill(['last_login_at' => now()])->save();

        $deviceName = trim((string) ($validated['deviceName'] ?? 'mobile'));
        $token = $user->createToken($deviceName !== '' ? $deviceName : 'mobile')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'tokenType' => 'Bearer',
            'user' => UserProfileFormatter::detailed($user),
        ], 'ចូលប្រើប្រាស់ប្រព័ន្ធជោគជ័យ');
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'ចាកចេញពីប្រព័ន្ធជោគជ័យ');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(
            UserProfileFormatter::detailed($request->user()),
            'OK',
        );
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $currentToken = $user->currentAccessToken();
        $keepTokenId = $currentToken && isset($currentToken->id) ? (int) $currentToken->id : null;

        $revokedCount = $this->securityService->changePassword(
            $user,
            (string) $validated['current_password'],
            (string) $validated['new_password'],
            $keepTokenId,
        );

        return ApiResponse::success([
            'revokedOtherTokens' => $revokedCount,
        ], 'បានប្តូរពាក្យសម្ងាត់ដោយជោគជ័យ');
    }
}
