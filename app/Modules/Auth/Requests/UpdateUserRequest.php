<?php

namespace App\Modules\Auth\Requests;

use App\Models\User;
use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Admin) ?? false;
    }

    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:191', Rule::unique('users', 'email')->ignore($target->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'status' => ['required', Rule::enum(AccountStatus::class)],
            'password' => ['nullable', Password::min(8)->mixedCase()->numbers()],
        ];
    }
}
