<?php

namespace App\Modules\Monitoring\Requests;

use App\Modules\Auth\Domain\UserRole;
use App\Modules\Monitoring\Domain\ActivityEventType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Strictly validates untrusted browser activity telemetry before ingestion (FR-12).
 */
class LogAttemptEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isActive() && $user->hasRole(UserRole::Student);
    }

    public function rules(): array
    {
        return [
            'event_type' => ['required', 'string', Rule::enum(ActivityEventType::class)],
            'client_event_id' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'details' => ['nullable', 'array', 'max:10'],
        ];
    }
}
