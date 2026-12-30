<?php

declare(strict_types=1);

namespace App\Http\Requests\Banking;

use App\Enums\AccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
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
            'account_name' => ['required', 'string', 'max:80'],
            'account_type' => ['required', 'string', Rule::in([AccountType::Checking->value, AccountType::Savings->value])],
            'initial_deposit' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ];
    }
}
