<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TelegramSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function getRedirectUrl(): string
    {
        return route('users.index');
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'token' => ['nullable', 'string', 'regex:/^\d{6,}:[A-Za-z0-9_-]{20,}$/'],
            'chat_id' => ['nullable', 'string', 'regex:/^-?\d{1,20}$/'],
            'products' => ['array'],
            'products.*' => ['integer', 'exists:products,id'],
            'report_time' => ['nullable', 'integer', 'between:0,23'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.regex' => 'The bot token is not valid.',
            'chat_id.regex' => 'The chat ID must be numeric.',
            'products.*.exists' => 'One of the selected products does not exist.',
            'report_time.integer' => 'Choose a full hour.',
            'report_time.between' => 'Choose a full hour.',
        ];
    }
}
