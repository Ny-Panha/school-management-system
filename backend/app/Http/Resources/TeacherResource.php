<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Teacher */
class TeacherResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $actor = $request->user();
        $canSeeSensitive = $actor && (
            $actor->role === UserRole::ADMIN
            || $actor->id === $this->user_id
        );

        return [
            'id' => $this->id,
            'userId' => $this->user_id,
            'teacherCode' => $this->teacher_code,
            'firstName' => $this->first_name,
            'lastName' => $this->last_name,
            'khmerName' => $this->khmer_name,
            'gender' => $this->gender?->value ?? $this->gender,
            'genderLabelKm' => $this->gender?->labelKm(),
            'specialization' => $this->specialization,
            'hireDate' => $this->hire_date?->toDateString(),
            'address' => $this->when($canSeeSensitive, $this->address),
            'avatarUrl' => $this->avatar_url,
            'homeroomClassesCount' => $this->whenCounted('homeroomClasses'),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'username' => $this->user->username,
                'email' => $this->when($canSeeSensitive, $this->user->email),
                'fullName' => $this->user->full_name,
                'phone' => $this->when($canSeeSensitive, $this->user->phone),
                'status' => $this->user->status?->value ?? $this->user->status,
            ]),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
