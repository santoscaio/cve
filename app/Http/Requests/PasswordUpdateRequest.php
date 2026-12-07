<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class PasswordUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $password = ['required', 'string', 'min:8', 'confirmed'];

        if ($this->ownAccount()) {
            $password[] = 'different:current_password';

            return [
                'current_password' => ['required', 'string'],
                'password' => $password,
            ];
        }

        return [
            'password' => $password,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Enter the current password.',
            'password.required' => 'Enter the new password.',
            'password.min' => 'The password must be at least 8 characters.',
            'password.confirmed' => 'The password confirmation does not match.',
            'password.different' => 'The new password must be different from the current one.',
        ];
    }

    private function ownAccount(): bool
    {
        $target = $this->route('user');

        if (! $target instanceof User) {
            return true;
        }

        return $this->user()?->is($target) ?? false;
    }
}
