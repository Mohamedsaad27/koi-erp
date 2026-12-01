<?php

namespace App\Modules\Access\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Deactivation requires a reason (sensitive action, audited); activation may include one.
 */
class ChangeUserStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('user'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => [$this->routeIs('access.users.deactivate') ? 'required' : 'nullable', 'string', 'max:500'],
        ];
    }
}
