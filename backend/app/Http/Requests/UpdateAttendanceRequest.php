<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use Illuminate\Validation\Rule;

class UpdateAttendanceRequest extends BaseSmsRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(AttendanceStatus::values())],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
