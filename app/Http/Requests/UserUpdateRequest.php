<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserUpdateRequest extends FormRequest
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
        $user = $this->route('user');
        $self = $user instanceof User && $this->user()?->is($user) === true;
        $password = ['nullable', 'string', 'min:8', 'confirmed'];

        if ($self) {
            $password[] = 'different:current_password';
        }

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'current_password' => [$self ? 'required_with:password' : 'nullable', 'nullable', 'string'],
            'password' => $password,
            'portuguese' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter the name.',
            'email.required' => 'Enter the email.',
            'email.email' => 'The email is not valid.',
            'email.unique' => 'This email is already in use.',
            'current_password.required_with' => 'Enter the current password.',
            'password.min' => 'The password must be at least 8 characters.',
            'password.confirmed' => 'The password confirmation does not match.',
            'password.different' => 'The new password must be different from the current one.',
        ];
    }
}
