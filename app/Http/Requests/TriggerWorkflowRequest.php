<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class TriggerWorkflowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'idempotency_key' => ['sometimes', 'string', 'max:128'],
            'payload' => ['required', 'array'],
        ];
    }
}
