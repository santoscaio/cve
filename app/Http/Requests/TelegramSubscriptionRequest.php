<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TelegramSubscriptionRequest extends FormRequest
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
        return [
            'token' => ['nullable', 'string', 'regex:/^\d{6,}:[A-Za-z0-9_-]{20,}$/'],
            'chat_id' => ['nullable', 'string', 'regex:/^-?\d{1,20}$/'],
            'products' => ['array'],
            'products.*' => ['integer', 'exists:products,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.regex' => 'O token do robô não é válido.',
            'chat_id.regex' => 'O ID do chat tem de ser numérico.',
            'products.*.exists' => 'Um dos produtos escolhidos não existe.',
        ];
    }
}
