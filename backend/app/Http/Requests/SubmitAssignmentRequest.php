<?php

namespace App\Http\Requests;

class SubmitAssignmentRequest extends BaseSmsRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeCamelCaseAliases([
            'noteText' => 'note_text',
            'attachmentUrl' => 'attachment_url',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note_text' => ['nullable', 'string', 'max:5000', 'required_without:attachment_url'],
            'attachment_url' => ['nullable', 'url', 'max:500', 'required_without:note_text'],
        ];
    }
}
