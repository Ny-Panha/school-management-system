<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;

class UserSecurityService
{
    /**
     * @param  array{search?: string|null, role?: string|null, status?: string|null}  $filters
     */
    public function paginateUsers(array $filters, int $limit = 20): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $role = trim((string) ($filters['role'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));

        return User::query()
            ->when($search !== '', function (Builder $q) use ($search): void {
                $like = '%'.strtolower($search).'%';
                $q->where(function (Builder $sub) use ($like): void {
                    $sub->whereRaw('LOWER(full_name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(username) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(phone, \'\')) LIKE ?', [$like]);
                });
            })
            ->when($role !== '', fn (Builder $q) => $q->where('role', $role))
            ->when($status !== '', fn (Builder $q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate($limit)
            ->withQueryString();
    }

    /**
     * Change the authenticated user's password and revoke all other Sanctum tokens.
     */
    public function changePassword(
        User $user,
        string $currentPassword,
        string $newPassword,
        ?int $keepTokenId = null,
    ): int {
        if (! Hash::check($currentPassword, $user->password_hash)) {
            throw new BusinessRuleException(
                422,
                'VALIDATION_ERROR',
                'ពាក្យសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវទេ',
            );
        }

        if (Hash::check($newPassword, $user->password_hash)) {
            throw new BusinessRuleException(
                422,
                'VALIDATION_ERROR',
                'ពាក្យសម្ងាត់ថ្មីត្រូវតែខុសពីពាក្យសម្ងាត់បច្ចុប្បន្ន',
            );
        }

        $user->forceFill([
            'password_hash' => Hash::make($newPassword),
        ])->save();

        $tokensQuery = $user->tokens();
        if ($keepTokenId !== null) {
            $tokensQuery->where('id', '!=', $keepTokenId);
        }

        return (int) $tokensQuery->delete();
    }

    /**
     * Admin resets a target user's password and revokes all their Sanctum tokens.
     */
    public function resetPassword(User $actor, User $target, string $newPassword): int
    {
        $target->forceFill([
            'password_hash' => Hash::make($newPassword),
        ])->save();

        return (int) $target->tokens()->delete();
    }

    /**
     * Admin updates a target user's status (ACTIVE / SUSPENDED / INACTIVE).
     * Revokes all active Sanctum tokens when deactivated or suspended.
     */
    public function updateStatus(User $actor, User $target, UserStatus $status): User
    {
        if ($actor->id === $target->id && $status !== UserStatus::ACTIVE) {
            throw new BusinessRuleException(
                400,
                'BUSINESS_RULE_VIOLATION',
                'អ្នកមិនអាចផ្អាក ឬបិទគណនីខ្លួនឯងបានទេ',
            );
        }

        $target->forceFill([
            'status' => $status,
        ])->save();

        if ($status !== UserStatus::ACTIVE) {
            $target->tokens()->delete();
        }

        return $target->fresh();
    }
}
