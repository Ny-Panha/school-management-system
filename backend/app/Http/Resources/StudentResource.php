<?php

namespace App\Http\Resources;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Student */
class StudentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'userId' => $this->user_id,
            'studentCode' => $this->student_code,
            'firstName' => $this->first_name,
            'lastName' => $this->last_name,
            'khmerName' => $this->khmer_name,
            'gender' => $this->gender?->value ?? $this->gender,
            'genderLabelKm' => $this->gender?->labelKm(),
            'dateOfBirth' => $this->date_of_birth?->toDateString(),
            'admissionDate' => $this->admission_date?->toDateString(),
            'address' => $this->address,
            'emergencyPhone' => $this->emergency_phone,
            'avatarUrl' => $this->avatar_url,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'username' => $this->user->username,
                'email' => $this->user->email,
                'fullName' => $this->user->full_name,
                'phone' => $this->user->phone,
                'status' => $this->user->status?->value ?? $this->user->status,
            ]),
            'parents' => $this->whenLoaded('studentParents', fn () => $this->studentParents
                ->filter(fn ($link) => $link->parentProfile !== null)
                ->map(fn ($link) => [
                    'id' => $link->parentProfile->id,
                    'firstName' => $link->parentProfile->first_name,
                    'lastName' => $link->parentProfile->last_name,
                    'khmerName' => $link->parentProfile->khmer_name,
                    'phone' => $link->parentProfile->phone,
                    'relationship' => $link->relationship?->value ?? $link->relationship,
                    'relationshipLabelKm' => $link->relationship?->labelKm(),
                    'isPrimary' => (bool) $link->is_primary,
                    'receiveAlerts' => (bool) $link->receive_alerts,
                ])
                ->values()
                ->all()),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
