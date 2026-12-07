<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Enrollment;
use App\Models\SmsNotification;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    /**
     * @param  array{is_read?: bool|string|null, type?: string|null}  $filters
     */
    public function paginateForUser(User $user, array $filters, int $limit = 20): LengthAwarePaginator
    {
        $isRead = $filters['is_read'] ?? null;
        $type = trim((string) ($filters['type'] ?? ''));

        return SmsNotification::query()
            ->with('sender:id,full_name,role')
            ->where('recipient_user_id', $user->id)
            ->when($isRead !== null && $isRead !== '', function (Builder $q) use ($isRead): void {
                $flag = filter_var($isRead, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($flag !== null) {
                    $q->where('is_read', $flag);
                }
            })
            ->when($type !== '', fn (Builder $q) => $q->where('type', $type))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($limit)
            ->withQueryString();
    }

    public function unreadCount(User $user): int
    {
        return SmsNotification::query()
            ->where('recipient_user_id', $user->id)
            ->where('is_read', false)
            ->count();
    }

    public function markAsRead(User $user, SmsNotification $notification): SmsNotification
    {
        if ((int) $notification->recipient_user_id !== (int) $user->id) {
            throw new BusinessRuleException(403, 'FORBIDDEN', 'អ្នកមិនមានសិទ្ធិកែប្រែសារជូនដំណឹងរបស់អ្នកដទៃទេ');
        }

        if (! $notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        return $notification->fresh('sender:id,full_name,role');
    }

    public function markAllAsRead(User $user): int
    {
        return SmsNotification::query()
            ->where('recipient_user_id', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }

    /**
     * @param  array<int, int>  $recipientUserIds
     */
    public function sendToUsers(
        array $recipientUserIds,
        NotificationType $type,
        string $title,
        string $body,
        ?int $senderUserId = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): int {
        $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $recipientUserIds))));
        if ($uniqueIds === []) {
            return 0;
        }

        $now = now();
        $rows = array_map(fn (int $recipientId): array => [
            'recipient_user_id' => $recipientId,
            'sender_user_id' => $senderUserId,
            'type' => $type->value,
            'title' => $title,
            'body' => $body,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'is_read' => false,
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ], $uniqueIds);

        SmsNotification::query()->insert($rows);

        return count($rows);
    }

    /**
     * Resolves student user + alert-enabled linked parent user IDs.
     *
     * @return list<int>
     */
    public function resolveStudentAndParentUserIds(Student $student): array
    {
        $student->loadMissing(['user', 'studentParents.parentProfile.user']);

        $ids = [];
        if ($student->user && $student->user->deleted_at === null) {
            $ids[] = (int) $student->user->id;
        }

        foreach ($student->studentParents as $link) {
            if ($link->receive_alerts && $link->parentProfile?->user && $link->parentProfile->user->deleted_at === null) {
                $ids[] = (int) $link->parentProfile->user->id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Broadcasts a manual notification by targetType ('USER' | 'ROLE' | 'CLASS').
     *
     * @param  array{target_type: string, target_ids: array<int, int|string>, include_parents?: bool, type?: string, title: string, body: string}  $data
     */
    public function broadcast(User $sender, array $data): int
    {
        return DB::transaction(function () use ($sender, $data): int {
            $targetType = strtoupper((string) $data['target_type']);
            $targetIds = $data['target_ids'] ?? [];
            $includeParents = (bool) ($data['include_parents'] ?? true);
            $type = NotificationType::tryFrom((string) ($data['type'] ?? NotificationType::ANNOUNCEMENT->value))
                ?? NotificationType::ANNOUNCEMENT;

            if ($sender->role === UserRole::TEACHER && $targetType !== 'CLASS') {
                throw new BusinessRuleException(403, 'FORBIDDEN', 'គ្រូបង្រៀនអាចផ្ញើសារជូនដំណឹងបានតែទៅថ្នាក់រៀនរបស់ខ្លួនប៉ុណ្ណោះ');
            }

            $recipientUserIds = [];

            if ($targetType === 'USER') {
                $recipientUserIds = User::query()
                    ->whereIn('id', array_map('intval', $targetIds))
                    ->pluck('id')
                    ->all();
            } elseif ($targetType === 'ROLE') {
                $roles = array_values(array_filter(array_map(fn ($r) => strtoupper((string) $r), $targetIds)));
                $recipientUserIds = User::query()
                    ->whereIn('role', $roles)
                    ->where('status', 'ACTIVE')
                    ->pluck('id')
                    ->all();
            } elseif ($targetType === 'CLASS') {
                $classIds = array_map('intval', $targetIds);

                if ($sender->role === UserRole::TEACHER) {
                    $teacherId = $sender->teacher?->id;
                    if (! $teacherId) {
                        throw new BusinessRuleException(403, 'FORBIDDEN', 'គណនីគ្រូបង្រៀនមិនទាន់មានប្រវត្តិរូបទេ');
                    }

                    foreach ($classIds as $classId) {
                        $assigned = DB::table('classes')
                            ->where('id', $classId)
                            ->whereNull('deleted_at')
                            ->where(function ($q) use ($teacherId): void {
                                $q->where('homeroom_teacher_id', $teacherId)
                                    ->orWhereExists(function ($sub) use ($teacherId): void {
                                        $sub->selectRaw('1')
                                            ->from('schedules')
                                            ->whereColumn('schedules.class_id', 'classes.id')
                                            ->where('schedules.teacher_id', $teacherId)
                                            ->whereNull('schedules.deleted_at');
                                    });
                            })
                            ->exists();

                        if (! $assigned) {
                            throw new BusinessRuleException(403, 'FORBIDDEN', 'អ្នកមិនមានសិទ្ធិផ្ញើសារទៅថ្នាក់រៀនក្រៅការទទួលបន្ទុកទេ');
                        }
                    }
                }

                $enrollments = Enrollment::query()
                    ->with(['student.user', 'student.studentParents.parentProfile.user'])
                    ->whereIn('class_id', $classIds)
                    ->where('status', EnrollmentStatus::ACTIVE->value)
                    ->get();

                foreach ($enrollments as $enr) {
                    if ($enr->student?->user) {
                        $recipientUserIds[] = (int) $enr->student->user->id;
                    }
                    if ($includeParents && $enr->student) {
                        foreach ($enr->student->studentParents as $link) {
                            if ($link->receive_alerts && $link->parentProfile?->user) {
                                $recipientUserIds[] = (int) $link->parentProfile->user->id;
                            }
                        }
                    }
                }
            }

            return $this->sendToUsers(
                $recipientUserIds,
                $type,
                trim((string) $data['title']),
                trim((string) $data['body']),
                $sender->id,
                $targetType,
                is_numeric($targetIds[0] ?? null) ? (int) $targetIds[0] : null,
            );
        });
    }
}
