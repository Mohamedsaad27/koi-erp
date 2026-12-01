<?php

namespace App\Shared\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Optional, audited reason for archiving or restoring master data.
 * Authorization is checked by the controller through the record's policy.
 */
class RecordStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => __('ui.record_status.reason')];
    }
}
