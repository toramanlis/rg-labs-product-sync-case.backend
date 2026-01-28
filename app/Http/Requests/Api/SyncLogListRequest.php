<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class SyncLogListRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'provider_id' => ['sometimes', 'integer', 'exists:providers,id'],
            'provider_type' => ['sometimes', 'string'],
            'external_id' => ['sometimes', 'string', 'max:16'],
            'product_id' => ['sometimes', 'integer', 'exists:products,id'],
        ];
    }
}
