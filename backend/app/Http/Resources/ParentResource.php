<?php

namespace App\Http\Resources;

use App\Models\ParentProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ParentProfile */
class ParentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'userId' => $this->user_id,
            'firstName' => $this->first_name,
            'lastName' => $this->last_name,
            'khmerName' => $this->khmer_name,
            'occupation' => $this->occupation,
            'phone' => $this->phone,
            'address' => $this->address,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'username' => $this->user->username,
                'email' => $this->user->email,
                'fullName' => $this->user->full_name,
                'phone' => $this->user->phone,
                'status' => $this->user->status?->value ?? $this->user->status,
            ]),
            'children' => $this->whenLoaded('studentParents', fn () => $this->studentParents
                ->filter(fn ($link) => $link->student !== null)
                ->map(fn ($link) => [
                    'id' => $link->student->id,
                    'studentCode' => $link->student->student_code,
                    'firstName' => $link->student->first_name,
                    'lastName' => $link->student->last_name,
                    'khmerName' => $link->student->khmer_name,
                    'relationship' => $link->relationship?->value ?? $link->relationship,
                    'relationshipLabelKm' => $link->relationship?->labelKm(),
                    'isPrimary' => (bool) $link->is_primary,
                ])
                ->values()
                ->all()),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
