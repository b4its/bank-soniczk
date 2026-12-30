<?php

declare(strict_types=1);

namespace App\Http\Requests\Security;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'auth_method' => ['required', 'string', Rule::in(['pin', 'gesture', 'clicker'])],
            'spatial_direction' => ['required', 'string', Rule::in(['left', 'center', 'right'])],
            'privacy_shield' => ['nullable', 'boolean'],
            'eyewear_volume' => ['required', 'integer', 'min:0', 'max:100'],
            'clicker_enabled' => ['nullable', 'boolean'],
            'clicker_volume' => ['required', 'integer', 'min:0', 'max:100'],
        ];
    }
}
