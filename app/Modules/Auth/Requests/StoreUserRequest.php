<?php

namespace App\Modules\Auth\Requests;

use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Admin) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:191', 'unique:users,email'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'status' => ['required', Rule::enum(AccountStatus::class)],
            'password' => ['required', Password::min(8)->mixedCase()->numbers()],
        ];
    }
}
