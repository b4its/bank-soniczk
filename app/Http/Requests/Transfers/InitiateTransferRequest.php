<?php

declare(strict_types=1);

namespace App\Http\Requests\Transfers;

use App\Enums\TransferType;
use App\Support\BankDirectory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InitiateTransferRequest extends FormRequest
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
        $type = (string) $this->input('transfer_type', TransferType::Internal->value);

        return [
            'source_account_id' => ['required', 'integer'],
            'transfer_type' => [
                'required',
                'string',
                Rule::in([
                    TransferType::Internal->value,
                    TransferType::External->value,
                    TransferType::OwnAccount->value,
                ]),
            ],
            'own_destination_account_id' => [
                Rule::when($type === TransferType::OwnAccount->value, ['required', 'integer'], ['nullable', 'integer']),
            ],
            'recipient_bank_code' => [
                Rule::when($type === TransferType::External->value, ['required', 'string', Rule::in(BankDirectory::codes())], ['nullable', 'string']),
            ],
            'recipient_account_number' => [
                Rule::when($type !== TransferType::OwnAccount->value, ['required', 'string', 'min:6', 'max:32'], ['nullable', 'string']),
            ],
            'recipient_name' => [
                Rule::when($type === TransferType::External->value, ['required', 'string', 'max:120'], ['nullable', 'string', 'max:120']),
            ],
            'selected_recipient_id' => ['nullable', 'integer'],
            'amount' => ['required', 'integer', 'min:10000', 'max:250000000'],
            'note' => ['nullable', 'string', 'max:160'],
            'save_recipient' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.min' => 'Minimum transfer amount is Rp 10.000.',
        ];
    }
}
