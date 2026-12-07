<?php

namespace App\Http\Resources;

use App\Models\SmsNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SmsNotification */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'recipientUserId' => $this->recipient_user_id,
            'senderUserId' => $this->sender_user_id,
            'type' => $this->type?->value ?? $this->type,
            'typeLabelKm' => $this->type?->labelKm(),
            'title' => $this->title,
            'body' => $this->body,
            'referenceType' => $this->reference_type,
            'referenceId' => $this->reference_id,
            'isRead' => (bool) $this->is_read,
            'readAt' => $this->read_at?->toIso8601String(),
            'sender' => $this->whenLoaded('sender', fn () => $this->sender ? [
                'id' => $this->sender->id,
                'fullName' => $this->sender->full_name,
                'role' => $this->sender->role?->value ?? $this->sender->role,
            ] : null),
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
