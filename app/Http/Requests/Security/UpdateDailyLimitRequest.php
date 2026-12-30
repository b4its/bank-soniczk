<?php

declare(strict_types=1);

namespace App\Http\Requests\Security;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDailyLimitRequest extends FormRequest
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
            'bank_account_id' => ['required', 'integer'],
            'daily_limit' => ['required', 'integer', 'min:500000', 'max:250000000'],
        ];
    }
}
