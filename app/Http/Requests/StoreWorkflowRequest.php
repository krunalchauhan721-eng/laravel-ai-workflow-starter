<?php

namespace App\Http\Requests;

use App\Domain\Workflows\Enums\AiProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreWorkflowRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'provider' => ['sometimes', 'string', Rule::enum(AiProvider::class)],
            'model' => ['sometimes', 'string', 'max:80'],
            'system_prompt' => ['required', 'string', 'max:4000'],
            'requires_approval' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
