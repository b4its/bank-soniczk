<?php

declare(strict_types=1);

namespace App\Http\Requests\Banking;

use App\Support\BankDirectory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRecipientRequest extends FormRequest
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
            'bank_code' => ['required', 'string', Rule::in(BankDirectory::codes())],
            'account_number' => ['required', 'string', 'min:6', 'max:24'],
            'account_holder_name' => ['required', 'string', 'max:120'],
            'alias' => ['nullable', 'string', 'max:80'],
            'is_favorite' => ['nullable', 'boolean'],
        ];
    }
}
